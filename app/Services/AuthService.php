<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        protected UserRepository $users
    ) {}

    public function attempt(array $credentials, bool $remember = false): ?User
    {
        $user = $this->users->findByEmail($credentials['email'] ?? '');

        if (! $user || ! Hash::check($credentials['password'] ?? '', $user->password)) {
            return null;
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'email' => ['Your account is inactive or suspended.'],
            ]);
        }

        auth()->login($user, $remember);

        return $user;
    }

    public function register(array $data): User
    {
        $user = $this->users->create($data);

        event(new Registered($user));

        return $user;
    }

    public function webLogout(Request $request): void
    {
        auth()->guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
