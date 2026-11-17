<?php

namespace App\Console\Commands;

use App\Support\MediaDisk;
use Illuminate\Console\Command;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

class ReprocessImages extends Command
{
    protected $signature = 'images:reprocess
                            {--dry-run : Only report what would change}
                            {--cover-width=1600 : Max width for covers}
                            {--gallery-width=1200 : Max width for gallery photos}';

    protected $description = 'Re-encode existing invitation images as WebP and strip EXIF metadata';

    public function handle(): int
    {
        $manager = new ImageManager(new Driver);
        $dryRun = (bool) $this->option('dry-run');
        $disk = MediaDisk::disk();

        $targets = [
            'invitations/covers' => (int) $this->option('cover-width'),
            'invitations/gallery' => (int) $this->option('gallery-width'),
            'template-thumbnails' => 1200,
        ];

        $processed = 0;
        $skipped = 0;

        foreach ($targets as $directory => $maxWidth) {
            // `directoryExists` rather than `exists`: on object storage a
            // prefix is not an object, so `exists('invitations/covers')` is
            // always false and the command would silently do nothing.
            if (! $disk->directoryExists($directory)) {
                continue;
            }

            foreach ($disk->files($directory) as $path) {
                if (str_ends_with($path, '.webp')) {
                    $skipped++;

                    continue;
                }

                try {
                    // Read by contents, not `path()`: a remote disk has no
                    // local path, and Intervention accepts raw image bytes.
                    $image = $manager->read($disk->get($path));
                } catch (Throwable) {
                    $this->warn("Unreadable, skipped: {$path}");
                    $skipped++;

                    continue;
                }

                $target = pathinfo($path, PATHINFO_DIRNAME).'/'.pathinfo($path, PATHINFO_FILENAME).'.webp';

                if ($dryRun) {
                    $this->line("would convert: {$path} → {$target}");
                    $processed++;

                    continue;
                }

                // Re-encoding drops every metadata block; GD has no profile API.
                if ($image->width() > $maxWidth) {
                    $image->scaleDown(width: $maxWidth);
                }

                $disk->put($target, (string) $image->toWebp(quality: 80), MediaDisk::writeOptions($target));
                MediaDisk::forget($path);

                $this->line("converted: {$path} → {$target}");
                $processed++;
            }
        }

        $this->info(($dryRun ? '[dry-run] ' : '')."Processed {$processed}, skipped {$skipped}.");

        return self::SUCCESS;
    }
}
