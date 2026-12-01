<?php

namespace App\Console\Commands;

use App\Models\Invitation;
use App\Notifications\InvitationExpiringNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class RemindExpiringInvitations extends Command
{
    protected $signature = 'invitations:remind-expiring
                            {--days=7 : Remind when expiry is within N days}
                            {--dry-run : Report without sending email}';

    protected $description = 'Email owners of published invitations that expire within N days';

    public function handle(): int
    {
        $days = max(0, (int) $this->option('days'));
        $dryRun = (bool) $this->option('dry-run');

        $invitations = Invitation::query()
            ->with('user:id,name,email')
            ->where('is_published', true)
            ->whereNotNull('expired_at')
            ->whereDate('expired_at', '>=', today())
            ->whereDate('expired_at', '<=', today()->addDays($days))
            ->get();

        if ($invitations->isEmpty()) {
            $this->info('Nothing to remind.');

            return self::SUCCESS;
        }

        $sent = 0;

        foreach ($invitations as $invitation) {
            // Once per invitation per day, so the daily scheduler does not spam.
            $key = "invitation:expiry-reminder:{$invitation->id}:".today()->toDateString();

            if ($dryRun) {
                $this->line("would remind: {$invitation->slug} ({$invitation->expired_at?->toDateString()})");

                continue;
            }

            if (! Cache::add($key, true, now()->addHours(24))) {
                continue;
            }

            try {
                if ($invitation->user) {
                    Notification::send($invitation->user, new InvitationExpiringNotification($invitation));
                    $sent++;
                }
            } catch (\Throwable $e) {
                Cache::forget($key);
                $this->warn("failed to remind {$invitation->slug}: {$e->getMessage()}");
            }
        }

        $this->info($dryRun
            ? sprintf('[dry-run] %d invitations would be reminded.', $invitations->count())
            : sprintf('%d reminders sent.', $sent));

        return self::SUCCESS;
    }
}
