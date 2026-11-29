<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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

        // Akun non-aktif sengaja disamakan dengan kredensial salah (anti-enumeration).
        // Controller menampilkan pesan generik "The provided credentials do not match our records."
        // sehingga attacker tidak bisa membedakan mana akun yang ada tapi non-aktif.
        if ($user->status !== 'active') {
            return null;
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
