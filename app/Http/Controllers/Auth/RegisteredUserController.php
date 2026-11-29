<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    public function create(): Response
    {
        return Inertia::render('auth/register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = $this->authService->register($request->validated());

        // Auto-login (opsi resmi di task-feature/email-verification.md),
        // tetapi akses dashboard/admin tertutup middleware 'verified'
        // sampai user mengklik link verifikasi dari emailnya.
        auth()->login($user);

        return redirect()->route('verification.notice')
            ->with('success', 'Account created successfully. Please check your email to verify your account.');
    }
}
