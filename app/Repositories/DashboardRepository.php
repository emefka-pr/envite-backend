<?php

namespace App\Repositories;

use App\Models\Invitation;
use App\Models\User;

class DashboardRepository
{
    public function getCustomerMetrics(User $user): array
    {
        $invitation = $user->invitations()->with('template')->first();

        if (! $invitation) {
            return [
                'has_invitation' => false,
                'invitation' => null,
                'view_count' => 0,
                'rsvp_count' => 0,
                'attending_count' => 0,
                'declined_count' => 0,
                'unsure_count' => 0,
            ];
        }

        $counts = [
            'hadir' => 0,
            'tidak_hadir' => 0,
            'ragu' => 0,
        ];

        foreach ($invitation->rsvps as $rsvp) {
            $counts[$rsvp->attendance]++;
        }

        return [
            'has_invitation' => true,
            'invitation' => [
                'slug' => $invitation->slug,
                'groom_name' => $invitation->groom_name,
                'bride_name' => $invitation->bride_name,
                'template_name' => $invitation->template?->name,
                'is_published' => $invitation->is_published,
            ],
            'view_count' => $invitation->view_count,
            'rsvp_count' => $invitation->rsvps->count(),
            'attending_count' => $counts['hadir'],
            'declined_count' => $counts['tidak_hadir'],
            'unsure_count' => $counts['ragu'],
        ];
    }

    public function getInvitationBySlug(Invitation $invitation): Invitation
    {
        return $invitation->load(['template', 'rsvps', 'guests']);
    }
}
