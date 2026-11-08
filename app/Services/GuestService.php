<?php

namespace App\Services;

use App\Models\Guest;
use App\Models\User;
use App\Repositories\GuestRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class GuestService
{
    public function __construct(
        protected GuestRepository $guests
    ) {}

    public function listForUser(User $user): Collection
    {
        return $this->guests->listForUser($user);
    }

    public function createForUser(User $user, array $data): Guest
    {
        return $this->guests->createForUser($user, $data);
    }

    public function deleteForUser(User $user, int $id): void
    {
        $guest = $this->guests->findForUser($user, $id);

        if (! $guest) {
            throw ValidationException::withMessages([
                'guest' => ['Guest not found.'],
            ]);
        }

        $this->guests->delete($guest);
    }

    /**
     * @param  array<int, array{name: string, phone?: string|null}>  $rows
     * @return array{created: int, skipped: int}
     */
    public function importForUser(User $user, array $rows): array
    {
        return $this->guests->createManyForUser($user, $rows);
    }

    public function setAttending(Guest $guest, ?bool $attending): Guest
    {
        return $this->guests->setAttending($guest, $attending);
    }
}
