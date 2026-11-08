<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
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
        $disk = Storage::disk('public');

        $targets = [
            'invitations/covers' => (int) $this->option('cover-width'),
            'invitations/gallery' => (int) $this->option('gallery-width'),
            'template-thumbnails' => 1200,
        ];

        $processed = 0;
        $skipped = 0;

        foreach ($targets as $directory => $maxWidth) {
            if (! $disk->exists($directory)) {
                continue;
            }

            foreach ($disk->files($directory) as $path) {
                if (str_ends_with($path, '.webp')) {
                    $skipped++;

                    continue;
                }

                try {
                    $image = $manager->read($disk->path($path));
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

                $disk->put($target, (string) $image->toWebp(quality: 80));
                $disk->delete($path);

                $this->line("converted: {$path} → {$target}");
                $processed++;
            }
        }

        $this->info(($dryRun ? '[dry-run] ' : '')."Processed {$processed}, skipped {$skipped}.");

        return self::SUCCESS;
    }
}
