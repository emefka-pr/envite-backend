<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/forgot-password', [
            'status' => session('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Always answer the same way, whether or not the address is registered,
        // so the form cannot be used to enumerate accounts.
        Password::sendResetLink($request->only('email'));

        return back()->with(
            'success',
            'Jika email tersebut terdaftar, kami sudah mengirim tautan untuk mengatur ulang password.'
        );
    }
}
