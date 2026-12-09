<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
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

    /** Downloads a chosen AniList cover and processes it like an upload; null if it can't be fetched. */
    public function storeAniList(string $url, string $kind): ?string
    {
        if (! self::isAniListCover($url)) {
            return null;
        }

        try {
            // No redirects: a redirect could point somewhere internal.
            $response = Http::timeout(10)->withOptions(['allow_redirects' => false])->get($url);
        } catch (ConnectionException) {
            return null;
        }

        $body = $response->body();
        // Same limits as an upload: real JPEG/PNG/WebP, size and dimensions.
        $info = $response->successful() && strlen($body) <= self::MAX_KB * 1024 ? @getimagesizefromstring($body) : false;

        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] > self::MAX_SIDE || $info[1] > self::MAX_SIDE) {
            return null;
        }

        return $this->save($body, $kind, BinaryImageDecoder::class);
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
