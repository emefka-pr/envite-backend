<?php

use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\InvitationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();

    if (! $user) {
        return redirect()->route('login');
    }

    return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'dashboard');
})->name('home');

Route::middleware(['auth', 'role.customer'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('invitation/create', [InvitationController::class, 'create'])
        ->name('customer.invitation.create');
    Route::post('invitation', [InvitationController::class, 'store'])
        ->name('customer.invitation.store');
    Route::get('invitation/edit', [InvitationController::class, 'edit'])
        ->name('customer.invitation.edit');
    Route::put('invitation', [InvitationController::class, 'update'])
        ->name('customer.invitation.update');
    Route::post('invitation/cover', [InvitationController::class, 'uploadCover'])
        ->name('customer.invitation.cover');
    Route::post('invitation/gallery', [InvitationController::class, 'uploadGallery'])
        ->name('customer.invitation.gallery');

    Route::post('auth/ping', function () {
        return response()->noContent();
    })->name('auth.ping')->middleware('throttle:ping');
});

require __DIR__.'/admin.php';
require __DIR__.'/auth.php';
