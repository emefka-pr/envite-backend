<?php

namespace App\Console\Commands;

use App\Models\Invitation;
use App\Models\Template;
use App\Support\MediaDisk;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Re-encode legacy uploads as WebP.
 *
 * The rename is the delicate part: every converted file changes extension, so
 * the columns that store its path have to move with it, otherwise the row keeps
 * pointing at a file this command just deleted. Files are converted first, the
 * database is repointed second, and only then is the original removed.
 */
class ReprocessImages extends Command
{
    protected $signature = 'images:reprocess
                            {--dry-run : Only report what would change}
                            {--cover-width=1600 : Max width for covers}
                            {--gallery-width=1200 : Max width for gallery photos}';

    protected $description = 'Re-encode existing invitation images as WebP, strip EXIF metadata and repoint the database';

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
        $references = 0;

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

                $target = $this->targetPath($disk, $path);

                if ($dryRun) {
                    $this->line("would convert: {$path} → {$target}");
                    $processed++;
                    $references += $this->repoint($path, $target, dryRun: true);

                    continue;
                }

                // Re-encoding drops every metadata block; GD has no profile API.
                if ($image->width() > $maxWidth) {
                    $image->scaleDown(width: $maxWidth);
                }

                $disk->put($target, (string) $image->toWebp(quality: 80), MediaDisk::writeOptions($target));

                // Repoint before deleting: if the database write fails, the old
                // file is still there and nothing is broken.
                $moved = $this->repoint($path, $target);

                MediaDisk::forget($path);

                $this->line("converted: {$path} → {$target}".($moved > 0 ? " ({$moved} reference)".($moved === 1 ? '' : 's') : ''));

                $processed++;
                $references += $moved;
            }
        }

        $this->info(sprintf(
            '%sProcessed %d, skipped %d, references updated %d.',
            $dryRun ? '[dry-run] ' : '',
            $processed,
            $skipped,
            $references,
        ));

        return self::SUCCESS;
    }

    /**
     * Pick the `.webp` name for a file, never reusing an existing object.
     *
     * Two rows can legally hold `photo.jpg` and `photo.webp`; converting the
     * first must not overwrite the second, so a taken name gets a suffix.
     */
    protected function targetPath($disk, string $path): string
    {
        $directory = pathinfo($path, PATHINFO_DIRNAME);
        $name = pathinfo($path, PATHINFO_FILENAME);
        $target = "{$directory}/{$name}.webp";

        if (! $disk->exists($target)) {
            return $target;
        }

        do {
            $target = "{$directory}/{$name}-".Str::lower(Str::random(6)).'.webp';
        } while ($disk->exists($target));

        return $target;
    }

    /**
     * Move every stored reference from one path to another.
     *
     * @return int Number of rows that hold the old path.
     */
    protected function repoint(string $from, string $to, bool $dryRun = false): int
    {
        $count = 0;

        $covers = Invitation::query()->where('cover_image', $from)->count();

        if ($covers > 0) {
            if (! $dryRun) {
                Invitation::query()->where('cover_image', $from)->update(['cover_image' => $to]);
            }

            $count += $covers;
        }

        // `gallery` is an ordered JSON array: rewrite each row in place so the
        // photo order is preserved and other paths are untouched.
        foreach (Invitation::query()->whereJsonContains('gallery', $from)->get() as $invitation) {
            if (! $dryRun) {
                $invitation->gallery = array_values(array_map(
                    fn ($item) => $item === $from ? $to : $item,
                    $invitation->gallery ?? [],
                ));

                $invitation->save();
            }

            $count++;
        }

        $thumbnails = Template::query()->where('thumbnail', $from)->count();

        if ($thumbnails > 0) {
            if (! $dryRun) {
                Template::query()->where('thumbnail', $from)->update(['thumbnail' => $to]);
            }

            $count += $thumbnails;
        }

        return $count;
    }
}
