<?php

namespace App\Services;

use App\Support\MediaDisk;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use Throwable;

class ImageUploadService
{
    /**
     * Largest accepted image before decoding. Guards against decompression
     * bombs (a small file can expand to gigabytes in memory).
     */
    public const MAX_PIXELS = 40_000_000;

    public function __construct(
        protected ImageManager $manager
    ) {}

    /**
     * Normalise, strip EXIF, resize and re-encode an upload as WebP.
     *
     * @param  int  $maxWidth  Target width; images narrower than this are not upscaled.
     * @param  int  $minWidth  Reject images narrower than this (blurry in a hero).
     * @return string The stored path, relative to the configured media disk.
     */
    public function store(
        UploadedFile $file,
        string $directory,
        int $maxWidth = 1600,
        int $minWidth = 400,
    ): string {
        $this->guardDimensions($file, $minWidth);

        try {
            $image = $this->manager->read($file->getRealPath());
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'image' => ['Gambar tidak dapat dibaca. Coba file lain.'],
            ]);
        }

        // v3 auto-orients from EXIF while decoding. Re-encoding to WebP starts
        // from a fresh pixel buffer, so no EXIF/ICC/GPS block can survive —
        // `removeProfile()` is not used because GD cannot handle profiles.
        if ($image->width() > $maxWidth) {
            $image->scaleDown(width: $maxWidth);
        }

        // Never upscale: smaller images keep their size.
        $encoded = $image->toWebp(quality: 80);

        $path = trim($directory, '/').'/'.Str::random(40).'.webp';

        MediaDisk::disk()->put($path, (string) $encoded, MediaDisk::writeOptions($path));

        return $path;
    }

    /**
     * Reject images that are too small or whose pixel count is dangerous.
     */
    protected function guardDimensions(UploadedFile $file, int $minWidth): void
    {
        $size = @getimagesize($file->getRealPath());

        if ($size === false) {
            throw ValidationException::withMessages([
                'image' => ['File yang diunggah bukan gambar yang valid.'],
            ]);
        }

        [$width, $height] = $size;

        if ($width * $height > self::MAX_PIXELS) {
            throw ValidationException::withMessages([
                'image' => ['Resolusi gambar terlalu besar (maksimal 40 megapiksel).'],
            ]);
        }

        if ($width < $minWidth) {
            throw ValidationException::withMessages([
                'image' => ["Lebar gambar minimal {$minWidth}px."],
            ]);
        }
    }
}
