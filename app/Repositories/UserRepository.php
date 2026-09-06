<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository
{
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function find(int $id): ?User
    {
        return User::find($id);
    }

    public function paginateCustomers(int $perPage = 10): LengthAwarePaginator
    {
        return User::query()
            ->where('role', 'customer')
            ->orderByDesc('created_at')
            ->paginate($perPage, ['id', 'name', 'email', 'phone', 'status', 'created_at']);
    }

    public function updateStatus(User $user, string $status): bool
    {
        return $user->update(['status' => $status]);
    }

    public function create(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'role' => 'customer',
            'status' => 'active',
        ]);
    }

    public function count(): int
    {
        return User::count();
    }
}
