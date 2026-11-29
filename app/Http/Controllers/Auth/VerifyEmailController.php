<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VerifyEmailController extends Controller
{
    public function notice(Request $request): RedirectResponse|Response
    {
        // Defensive guard: jika user sudah terverifikasi (mis. baru saja
        // di-verify manual via tinker/SQL), jangan tampilkan halaman notice —
        // langsung redirect ke home. Ini menutup kasus stale session / race
        // di mana middleware `verified` belum merefleksikan perubahan di DB.
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            $home = $user->isAdmin() ? route('admin.dashboard') : route('dashboard');

            return redirect()->intended($home)
                ->with('success', 'Email sudah terverifikasi. Selamat datang!');
        }

        return Inertia::render('auth/verify-email', [
            'status' => $request->session('status'),
            'email' => $user->email,
        ]);
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->markEmailAsVerified();
        }

        $user = $request->user();
        $home = $user->isAdmin() ? route('admin.dashboard') : route('dashboard');

        return redirect()->intended($home)
            ->with('success', 'Email berhasil diverifikasi. Selamat datang!');
    }

    public function send(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            $home = $user->isAdmin() ? route('admin.dashboard') : route('dashboard');

            return redirect()->intended($home);
        }

        $user->sendEmailVerificationNotification();

        return back()->with('success', 'Link verifikasi baru telah dikirim ke email Anda.');
    }
}
