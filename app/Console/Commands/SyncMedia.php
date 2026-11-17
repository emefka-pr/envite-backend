<?php

namespace App\Console\Commands;

use App\Support\MediaDisk;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Copy uploaded media from one disk to another.
 *
 * Used when switching `MEDIA_DISK` (for example local `public` → `r2`): the
 * database keeps relative object paths, so the files only need to exist on the
 * new disk under the same path. Existing objects are never overwritten.
 */
class SyncMedia extends Command
{
    /** Directories that hold uploaded media. */
    private const DIRECTORIES = [
        'invitations/covers',
        'invitations/gallery',
        'template-thumbnails',
    ];

    protected $signature = 'media:sync
                            {--from=public : Disk that currently holds the files}
                            {--to= : Destination disk (defaults to MEDIA_DISK)}
                            {--dry-run : Report what would be copied without writing}';

    protected $description = 'Copy uploaded media between disks (e.g. public → r2)';

    public function handle(): int
    {
        $from = (string) $this->option('from');
        $to = (string) ($this->option('to') ?: MediaDisk::name());
        $dryRun = (bool) $this->option('dry-run');

        if ($from === $to) {
            $this->error("Source and destination are the same disk ({$from}).");

            return self::FAILURE;
        }

        $source = Storage::disk($from);
        $target = Storage::disk($to);

        $copied = 0;
        $skipped = 0;

        foreach (self::DIRECTORIES as $directory) {
            if (! $source->directoryExists($directory)) {
                continue;
            }

            foreach ($source->files($directory) as $path) {
                if ($target->exists($path)) {
                    $skipped++;

                    continue;
                }

                if ($dryRun) {
                    $this->line("would copy: {$path}");
                    $copied++;

                    continue;
                }

                $target->put($path, $source->get($path), MediaDisk::writeOptions($path));
                $this->line("copied: {$path}");
                $copied++;
            }
        }

        $this->info(($dryRun ? '[dry-run] ' : '')."Copied {$copied}, skipped {$skipped}.");

        return self::SUCCESS;
    }
}
