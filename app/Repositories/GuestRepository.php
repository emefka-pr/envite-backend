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
            'slug_code' => $this->generateCode(),
        ]);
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
