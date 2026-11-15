<?php

namespace App\Repositories;

use App\Models\Invitation;
use App\Models\User;
use App\Services\OrderService;
use App\Support\PreviewToken;

class DashboardRepository
{
    public function getCustomerMetrics(User $user): array
    {
        $invitation = $user->invitations()->with('template.tier')->first();

        if (! $invitation) {
            return [
                'has_invitation' => false,
                'invitation' => null,
                'view_count' => 0,
                'rsvp_count' => 0,
                'attending_count' => 0,
                'declined_count' => 0,
                'unsure_count' => 0,
                'attending_guests' => 0,
            ];
        }

        $counts = [
            'hadir' => 0,
            'tidak_hadir' => 0,
            'ragu' => 0,
        ];

        $attendingGuests = 0;

        foreach ($invitation->rsvps as $rsvp) {
            $counts[$rsvp->attendance]++;

            if ($rsvp->attendance === 'hadir') {
                $attendingGuests += $rsvp->guests ?? 1;
            }
        }

        return [
            'has_invitation' => true,
            'invitation' => [
                'slug' => $invitation->slug,
                'groom_name' => $invitation->groom_name,
                'bride_name' => $invitation->bride_name,
                'template_name' => $invitation->template?->name,
                'is_published' => $invitation->is_published,
                'expired_at' => $invitation->expired_at?->format('Y-m-d'),
                // The public API only answers with a valid guest token, so the
                // dashboard shares a guest link rather than a bare slug URL.
                'preview_url' => $this->guestPreviewUrl($invitation),
                'guest_count' => $invitation->guests()->count(),
                'has_guest' => $invitation->guests()->exists(),
                'opened_count' => $invitation->guests()->whereNotNull('first_opened_at')->count(),
                // Signed draft link: works before publishing and never counts as an open.
                'draft_preview_url' => $this->draftPreviewUrl($invitation),
                'requires_payment' => $invitation->template?->requiresPayment()
                    && ! app(OrderService::class)->isPaidForCurrentTemplate($invitation),
            ],
            'view_count' => $invitation->view_count,
            'rsvp_count' => $invitation->rsvps->count(),
            'attending_count' => $counts['hadir'],
            'declined_count' => $counts['tidak_hadir'],
            'unsure_count' => $counts['ragu'],
            'attending_guests' => $attendingGuests,
        ];
    }

    /**
     * Build a shareable invitation URL using the first guest's token.
     *
     * Returns null when the invitation has no guests yet, because a bare slug
     * URL would answer 404 for everyone.
     */
    protected function guestPreviewUrl(Invitation $invitation): ?string
    {
        $guest = $invitation->guests()->orderBy('id')->first();

        if (! $guest) {
            return null;
        }

        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');

        return "{$frontendUrl}/{$invitation->slug}?to={$guest->slug_code}";
    }

    /**
     * Signed, one-hour preview link that works for drafts as well.
     */
    protected function draftPreviewUrl(Invitation $invitation): string
    {
        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');
        $token = app(PreviewToken::class)->make($invitation->slug);

        return "{$frontendUrl}/{$invitation->slug}?preview={$token}";
    }

    public function getInvitationBySlug(Invitation $invitation): Invitation
    {
        return $invitation->load(['template', 'rsvps', 'guests']);
    }
}
