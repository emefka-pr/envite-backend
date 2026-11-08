<?php

namespace App\Repositories;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class GuestRepository
{
    public function listForUser(User $user): Collection
    {
        return $user->invitations()
            ->first()
            ?->guests()
            ->orderBy('name')
            ->get() ?? new Collection;
    }

    public function findForUser(User $user, int $id): ?Guest
    {
        return $user->invitations()
            ->first()
            ?->guests()
            ->find($id);
    }

    public function findByInvitationAndCode(Invitation $invitation, string $code): ?Guest
    {
        return $invitation->guests()->where('slug_code', $code)->first();
    }

    public function createForUser(User $user, array $data): Guest
    {
        $invitation = $user->invitations()->firstOrFail();

        return $invitation->guests()->create([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'max_pax' => $data['max_pax'] ?? null,
            'slug_code' => $this->generateCode(),
        ]);
    }

    /**
     * Bulk-create guests from a pasted list.
     *
     * Names are trimmed, blank lines dropped and case-insensitive duplicates
     * (against both the submitted list and existing guests) skipped.
     *
     * @param  array<int, array{name: string, phone?: string|null}>  $rows
     * @return array{created: int, skipped: int}
     */
    public function createManyForUser(User $user, array $rows): array
    {
        $invitation = $user->invitations()->firstOrFail();

        $existing = $invitation->guests()
            ->pluck('name')
            ->map(fn (string $name) => mb_strtolower(trim($name)))
            ->all();

        $seen = array_flip($existing);
        $created = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $name = trim($row['name']);

            if ($name === '') {
                $skipped++;

                continue;
            }

            $key = mb_strtolower($name);

            if (isset($seen[$key])) {
                $skipped++;

                continue;
            }

            $seen[$key] = true;

            $invitation->guests()->create([
                'name' => $name,
                'phone' => $row['phone'] ?? null,
                'slug_code' => $this->generateCode(),
            ]);

            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    public function delete(Guest $guest): bool
    {
        return $guest->delete();
    }

    public function setAttending(Guest $guest, ?bool $attending): Guest
    {
        $guest->update(['is_attending' => $attending]);

        return $guest->refresh();
    }

    public function generateCode(): string
    {
        do {
            $code = Str::random(16);
        } while (Guest::where('slug_code', $code)->exists());

        return $code;
    }
}
