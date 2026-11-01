<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    public function create(): Response
    {
        return Inertia::render('auth/login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $this->authService->attempt(
            $request->only('email', 'password'),
            $request->boolean('remember'),
        );

        if (! $user) {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();

        $home = $user->isAdmin() ? route('admin.dashboard') : route('dashboard');

        return redirect()->intended($home)
            ->with('success', 'Login successful.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->authService->webLogout($request);

        return redirect('/login');
    }
}
