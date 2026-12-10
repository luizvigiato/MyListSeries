<?php

namespace App\Support;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Intervention\Image\Decoders\BinaryImageDecoder;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Turns uploads into small WebP files on the public disk (PLANEJAMENTO §11).
 * The database only ever stores the returned path.
 */
class ImageStore
{
    public const COVER = 'cover';

    public const PHOTO = 'photo';

    /** Folder, saved size (max, center crop) and minimum upload size per kind. */
    private const KINDS = [
        self::COVER => ['dir' => 'covers', 'width' => 600, 'height' => 900, 'min_width' => 300, 'min_height' => 450],
        self::PHOTO => ['dir' => 'photos', 'width' => 400, 'height' => 400, 'min_width' => 128, 'min_height' => 128],
    ];

    private const MAX_SIDE = 6000;

    private const MAX_KB = 5120;

    /** The only host covers are downloaded from (SSRF protection, §11.5). */
    public const ANILIST_PREFIX = 'https://s4.anilist.co/';

    /** @return list<mixed> */
    public static function rules(string $kind): array
    {
        $spec = self::KINDS[$kind];

        return [
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:'.self::MAX_KB,
            Rule::dimensions()
                ->minWidth($spec['min_width'])->minHeight($spec['min_height'])
                ->maxWidth(self::MAX_SIDE)->maxHeight(self::MAX_SIDE),
        ];
    }

    public function store(UploadedFile $file, string $kind): string
    {
        return $this->save($file->getRealPath(), $kind);
    }

    public static function isAniListCover(string $url): bool
    {
        return str_starts_with($url, self::ANILIST_PREFIX) && parse_url($url, PHP_URL_HOST) === 's4.anilist.co';
    }

    /**
     * Downloads an image link (an AniList pick or a pasted URL) and processes it
     * like an upload; null if it is refused or can't be fetched.
     */
    public function storeRemote(string $url, string $kind): ?string
    {
        $response = $this->fetch($url);

        if ($response === null) {
            return null;
        }

        $max = self::MAX_KB * 1024;
        $body = $response->body();
        // Same limits as an upload: real JPEG/PNG/WebP, size and dimensions.
        $info = $response->successful() && strlen($body) <= $max ? @getimagesizefromstring($body) : false;

        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] > self::MAX_SIDE || $info[1] > self::MAX_SIDE) {
            return null;
        }

        return $this->save($body, $kind, BinaryImageDecoder::class);
    }

    /**
     * GET with SSRF protection: every hop (up to 3 redirects) must be AniList's CDN
     * or resolve to a public IP, and the connection goes to the IP that was checked.
     */
    private function fetch(string $url): ?Response
    {
        $max = self::MAX_KB * 1024;

        for ($hop = 0; $hop <= 3; $hop++) {
            // AniList's CDN is a fixed public host; any other link must resolve to a public IP.
            $ip = self::isAniListCover($url) ? null : self::publicIp($url);

            if ($ip === null && ! self::isAniListCover($url)) {
                return null;
            }

            $options = [
                'allow_redirects' => false, // followed by hand below, so each hop is checked
                // Abort as soon as the download passes the upload limit (a huge file is never loaded whole).
                'progress' => function (int $total, int $downloaded) use ($max): void {
                    if ($total > $max || $downloaded > $max) {
                        throw new \RuntimeException('Image too large');
                    }
                },
            ];
            if ($ip !== null) {
                // Connect to the IP we checked, so DNS can't switch to an internal one in between.
                $host = (string) parse_url($url, PHP_URL_HOST);
                $port = parse_url($url, PHP_URL_PORT) ?? (parse_url($url, PHP_URL_SCHEME) === 'https' ? 443 : 80);
                $options['curl'] = [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]];
            }

            try {
                // Many image hosts refuse the default "GuzzleHttp" user agent.
                $response = Http::timeout(10)->withOptions($options)
                    ->withUserAgent(config('app.name').' (+'.config('app.url').')')
                    ->get($url);
            } catch (ConnectionException|\RuntimeException) { // Guzzle errors, including the size abort above
                return null;
            }

            if (! $response->redirect()) {
                return $response;
            }

            $url = (string) UriResolver::resolve(new Uri($url), new Uri((string) $response->header('Location')));
        }

        return null; // too many redirects
    }

    /**
     * The public IPv4 an http(s) link on port 80/443 points to, or null for
     * anything internal: loopback, private, link-local (cloud metadata), CGNAT, reserved.
     */
    public static function publicIp(string $url): ?string
    {
        $parts = parse_url($url);
        $scheme = $parts['scheme'] ?? '';
        $host = $parts['host'] ?? '';
        $port = $parts['port'] ?? null;

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || ! in_array($port, [null, 80, 443], true)) {
            return null;
        }

        // shortcut: IPv4 only (gethostbynamel); IPv6-only image hosts are refused, add AAAA checks if that matters.
        $ips = gethostbynamel($host) ?: [];

        foreach ($ips as $ip) {
            // GLOBAL_RANGE (PHP 8.2+) refuses private, loopback, link-local, CGNAT and reserved ranges.
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) === false) {
                return null; // one internal answer is enough to refuse
            }
        }

        return $ips[0] ?? null;
    }

    /**
     * @param  string  $input  file path, or raw bytes with BinaryImageDecoder
     * @param  class-string|null  $decoder  forces how $input is read (bytes must never be taken as a path)
     */
    private function save(string $input, string $kind, ?string $decoder = null): string
    {
        $spec = self::KINDS[$kind];
        $path = $spec['dir'].'/'.Str::uuid().'.webp';

        // autoOrientation (default) applies the EXIF rotation; re-encoding drops EXIF, GPS included.
        $webp = (new ImageManager(new Driver))
            ->read($input, $decoder ?? [])
            ->coverDown($spec['width'], $spec['height'])
            ->toWebp(quality: 80);

        Storage::disk('public')->put($path, (string) $webp);

        return $path;
    }

    /** Independent copy of a stored image (new UUID), e.g. a friend's cover. */
    public function copy(string $path): string
    {
        $copy = dirname($path).'/'.Str::uuid().'.webp';
        Storage::disk('public')->copy($path, $copy);

        return $copy;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
