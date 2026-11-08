<?php

namespace App\Repositories;

use App\Models\Invitation;
use App\Models\Rsvp;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RsvpRepository
{
    public function paginateForInvitation(
        Invitation $invitation,
        ?string $attendance = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        return $invitation->rsvps()
            ->with('guest:id,name')
            ->when($attendance !== null, fn ($query) => $query->where('attendance', $attendance))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Flip the public visibility of one RSVP's message.
     */
    public function setHidden(Rsvp $rsvp, bool $hidden): Rsvp
    {
        $rsvp->is_hidden = $hidden;
        $rsvp->save();

        return $rsvp->refresh();
    }

    /**
     * Aggregate counts for the invitation's RSVPs.
     *
     * Attending guests follow the dashboard rule: an RSVP with a null `guests`
     * value counts as one person.
     *
     * @return array<string, int>
     */
    public function summaryForInvitation(Invitation $invitation): array
    {
        $counts = $invitation->rsvps()
            ->selectRaw('attendance, COUNT(*) as total')
            ->groupBy('attendance')
            ->pluck('total', 'attendance');

        $attendingGuests = (int) $invitation->rsvps()
            ->where('attendance', 'hadir')
            ->get(['guests'])
            ->sum(fn ($rsvp) => $rsvp->guests ?? 1);

        return [
            'total' => (int) $counts->sum(),
            'hadir' => (int) ($counts['hadir'] ?? 0),
            'tidak_hadir' => (int) ($counts['tidak_hadir'] ?? 0),
            'ragu' => (int) ($counts['ragu'] ?? 0),
            'attending_guests' => $attendingGuests,
        ];
    }
}
