<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Rsvp;
use App\Repositories\RsvpRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class RsvpService
{
    public function __construct(
        protected RsvpRepository $rsvps
    ) {}

    /**
     * @return array{rsvps: LengthAwarePaginator, summary: array<string, int>}
     */
    public function listForInvitation(Invitation $invitation, ?string $attendance = null): array
    {
        return [
            'rsvps' => $this->rsvps->paginateForInvitation($invitation, $attendance),
            'summary' => $this->rsvps->summaryForInvitation($invitation),
        ];
    }

    /**
     * Hide or show one RSVP's message.
     *
     * Ownership is enforced by the caller resolving the RSVP through a query
     * scoped to the invitation (or by admin access).
     */
    public function setHidden(Invitation $invitation, int $rsvpId, bool $hidden): Rsvp
    {
        $rsvp = $invitation->rsvps()->find($rsvpId);

        if (! $rsvp) {
            throw ValidationException::withMessages([
                'rsvp' => ['Ucapan tidak ditemukan pada undangan ini.'],
            ]);
        }

        return $this->rsvps->setHidden($rsvp, $hidden);
    }

    /**
     * Normalise a raw `attendance` query value, ignoring anything unknown.
     */
    public function normalizeAttendanceFilter(mixed $attendance): ?string
    {
        return is_string($attendance) && in_array($attendance, ['hadir', 'tidak_hadir', 'ragu'], true)
            ? $attendance
            : null;
    }
}
