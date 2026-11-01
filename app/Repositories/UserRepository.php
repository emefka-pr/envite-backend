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

    public function paginateAll(int $perPage = 10): LengthAwarePaginator
    {
        return User::query()
            ->orderByDesc('created_at')
            ->paginate($perPage, ['id', 'name', 'email', 'phone', 'role', 'status', 'created_at']);
    }

    public function updateStatus(User $user, string $status): bool
    {
        return $user->update(['status' => $status]);
    }

    public function update(User $user, array $data): bool
    {
        return $user->update($data);
    }

    public function countAdmins(): int
    {
        return User::where('role', 'admin')->count();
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
