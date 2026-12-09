<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
        $spec = self::KINDS[$kind];
        $path = $spec['dir'].'/'.Str::uuid().'.webp';

        // autoOrientation (default) applies the EXIF rotation; re-encoding drops EXIF, GPS included.
        $webp = (new ImageManager(new Driver))
            ->read($file->getRealPath())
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
