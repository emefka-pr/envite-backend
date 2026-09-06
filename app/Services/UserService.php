<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;

class UserService
{
    public function __construct(
        protected UserRepository $users
    ) {}

    public function listCustomers(int $perPage = 10)
    {
        return $this->users->paginateCustomers($perPage);
    }

    public function find(int $id): ?User
    {
        return $this->users->find($id);
    }

    public function setStatus(User $user, string $status): User
    {
        $this->users->updateStatus($user, $status);

        return $user->refresh();
    }
}
