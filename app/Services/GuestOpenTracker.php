<?php

namespace App\Services;

use App\Models\Guest;
use App\Models\Invitation;

class GuestOpenTracker
{
    /**
     * Record that a guest opened the invitation envelope.
     *
     * Idempotent for the *unique* counters: `first_opened_at` is only written
     * once and `invitations.view_count` counts distinct guests, so refreshing
     * or re-opening never inflates the "invitations opened" metric.
     */
    public function markOpened(Guest $guest): Guest
    {
        if ($guest->first_opened_at === null) {
            $guest->first_opened_at = now();
        }

        $guest->last_opened_at = now();
        $guest->open_count = ($guest->open_count ?? 0) + 1;
        $guest->save();

        $this->syncInvitationViewCount($guest->invitation);

        return $guest;
    }

    /**
     * `view_count` == number of distinct guests that have ever opened the
     * invitation, which is what the dashboard labels as "dibuka".
     */
    public function syncInvitationViewCount(Invitation $invitation): void
    {
        $opened = $invitation->guests()->whereNotNull('first_opened_at')->count();

        if ($invitation->view_count !== $opened) {
            $invitation->view_count = $opened;
            $invitation->save();
        }
    }
}
