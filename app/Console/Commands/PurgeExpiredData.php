<?php

namespace App\Console\Commands;

use App\Models\Invitation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Anonymise personal data of invitations that expired long ago.
 *
 * The row itself survives so historical statistics stay coherent, but every
 * personally identifying field (guest names, RSVP names/messages, phone
 * numbers) is wiped and the uploaded media is deleted.
 */
class PurgeExpiredData extends Command
{
    protected $signature = 'data:purge-expired
                            {--days=90 : Days to keep after expired_at}
                            {--dry-run : Report what would change without touching data}';

    protected $description = 'Anonymise guests, RSVPs and media for invitations expired more than N days ago';

    public function handle(): int
    {
        $days = max(0, (int) $this->option('days'));
        $dryRun = (bool) $this->option('dry-run');

        $cutoff = today()->subDays($days);

        $invitations = Invitation::query()
            ->whereNotNull('expired_at')
            ->whereDate('expired_at', '<', $cutoff)
            ->get();

        if ($invitations->isEmpty()) {
            $this->info('Nothing to purge.');

            return self::SUCCESS;
        }

        $guests = 0;
        $rsvps = 0;
        $files = 0;

        foreach ($invitations as $invitation) {
            $rsvps += $invitation->rsvps()->count();
            $guests += $invitation->guests()->count();
            $files += count($invitation->gallery ?? []) + ($invitation->cover_image ? 1 : 0);

            if ($dryRun) {
                $this->line("would purge: {$invitation->slug}");

                continue;
            }

            $this->purge($invitation);
            $this->line("purged: {$invitation->slug}");
        }

        $prefix = $dryRun ? '[dry-run] ' : '';

        $this->info(sprintf(
            '%s%d invitations, %d guests, %d RSVPs, %d media files.',
            $prefix,
            $invitations->count(),
            $guests,
            $rsvps,
            $files,
        ));

        return self::SUCCESS;
    }

    protected function purge(Invitation $invitation): void
    {
        // Media first: the paths are about to be forgotten.
        foreach ($invitation->gallery ?? [] as $path) {
            Storage::disk('public')->delete($path);
        }

        if ($invitation->cover_image) {
            Storage::disk('public')->delete($invitation->cover_image);
        }

        $invitation->rsvps()->update([
            'name' => 'Tamu',
            'message' => null,
            'guest_id' => null,
        ]);

        // `slug_code` is unique and non-nullable, so replace it with a fresh
        // opaque value: the old share links stop working.
        $invitation->guests()->get()->each(function ($guest) {
            $guest->forceFill([
                'name' => 'Tamu',
                'phone' => null,
                'slug_code' => Str::random(16),
            ])->save();
        });

        $invitation->update([
            'cover_image' => null,
            'gallery' => [],
            'story' => null,
            'music_url' => null,
            'gift_accounts' => [],
            'gift_address' => null,
            'location_map_url' => null,
        ]);
    }
}
