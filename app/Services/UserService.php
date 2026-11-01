<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function __construct(
        protected UserRepository $users
    ) {}

    public function listAll(int $perPage = 10)
    {
        return $this->users->paginateAll($perPage);
    }

    public function find(int $id): ?User
    {
        return $this->users->find($id);
    }

    public function update(User $user, array $data, User $actor): User
    {
        if (isset($data['role']) && $data['role'] !== $user->role) {
            if ($user->id === $actor->id) {
                throw ValidationException::withMessages([
                    'role' => ['You cannot change your own role.'],
                ]);
            }

            if ($user->role === 'admin' && $this->users->countAdmins() <= 1) {
                throw ValidationException::withMessages([
                    'role' => ['You cannot demote the last admin.'],
                ]);
            }
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $this->users->update($user, $data);

        return $user->refresh();
    }

    public function setStatus(User $user, string $status, User $actor): User
    {
        if ($status !== 'active') {
            if ($user->id === $actor->id) {
                throw ValidationException::withMessages([
                    'status' => ['You cannot change your own status.'],
                ]);
            }

            if ($user->role === 'admin' && $this->users->countAdmins() <= 1) {
                throw ValidationException::withMessages([
                    'status' => ['You cannot suspend the last admin.'],
                ]);
            }
        }

        $this->users->updateStatus($user, $status);

        return $user->refresh();
    }

    public function updateProfile(User $user, array $data): User
    {
        $this->users->update($user, $data);

        return $user->refresh();
    }

    public function updatePassword(User $user, string $password): User
    {
        $this->users->update($user, ['password' => $password]);

        return $user->refresh();
    }
}
