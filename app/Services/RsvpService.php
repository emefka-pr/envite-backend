<?php

namespace App\Services;

use App\Models\Invitation;
use App\Repositories\RsvpRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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
     * Normalise a raw `attendance` query value, ignoring anything unknown.
     */
    public function normalizeAttendanceFilter(mixed $attendance): ?string
    {
        return is_string($attendance) && in_array($attendance, ['hadir', 'tidak_hadir', 'ragu'], true)
            ? $attendance
            : null;
    }
}
