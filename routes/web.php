<?php

use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\GuestController;
use App\Http\Controllers\Customer\InvitationController;
use App\Http\Controllers\Customer\RsvpController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();

    if (! $user) {
        return redirect()->route('login');
    }

    return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'dashboard');
})->name('home');

Route::middleware(['auth', 'verified', 'role.customer'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('invitation/create', [InvitationController::class, 'create'])
        ->name('customer.invitation.create');
    Route::post('invitation', [InvitationController::class, 'store'])
        ->name('customer.invitation.store');
    Route::get('invitation/edit', [InvitationController::class, 'edit'])
        ->name('customer.invitation.edit');
    Route::put('invitation', [InvitationController::class, 'update'])
        ->name('customer.invitation.update');
    Route::put('invitation/publish', [InvitationController::class, 'setPublish'])
        ->name('customer.invitation.publish');
    Route::post('invitation/cover', [InvitationController::class, 'uploadCover'])
        ->name('customer.invitation.cover');
    Route::delete('invitation/cover', [InvitationController::class, 'deleteCover'])
        ->name('customer.invitation.cover.destroy');
    Route::post('invitation/groom-photo', [InvitationController::class, 'uploadGroomPhoto'])
        ->name('customer.invitation.groom-photo');
    Route::delete('invitation/groom-photo', [InvitationController::class, 'deleteGroomPhoto'])
        ->name('customer.invitation.groom-photo.destroy');
    Route::post('invitation/bride-photo', [InvitationController::class, 'uploadBridePhoto'])
        ->name('customer.invitation.bride-photo');
    Route::delete('invitation/bride-photo', [InvitationController::class, 'deleteBridePhoto'])
        ->name('customer.invitation.bride-photo.destroy');
    Route::post('invitation/gift-qris', [InvitationController::class, 'uploadGiftQris'])
        ->name('customer.invitation.gift-qris');
    Route::delete('invitation/gift-qris', [InvitationController::class, 'deleteGiftQris'])
        ->name('customer.invitation.gift-qris.destroy');
    Route::post('invitation/gallery', [InvitationController::class, 'uploadGallery'])
        ->name('customer.invitation.gallery');
    Route::delete('invitation/gallery/{path}', [InvitationController::class, 'destroyGallery'])
        ->where('path', '.*')
        ->name('customer.invitation.gallery.destroy');

    Route::get('invitation/guests', [GuestController::class, 'index'])
        ->name('customer.invitation.guests');
    Route::get('invitation/guests/export', [GuestController::class, 'export'])
        ->name('customer.invitation.guests.export');
    Route::post('invitation/guests', [GuestController::class, 'store'])
        ->name('customer.invitation.guests.store');
    Route::post('invitation/guests/import', [GuestController::class, 'import'])
        ->name('customer.invitation.guests.import');
    Route::delete('invitation/guests/{guest}', [GuestController::class, 'destroy'])
        ->name('customer.invitation.guests.destroy');

    Route::get('invitation/rsvps', [RsvpController::class, 'index'])
        ->name('customer.invitation.rsvps');
    Route::get('invitation/rsvps/export', [RsvpController::class, 'export'])
        ->name('customer.invitation.rsvps.export');
    Route::put('invitation/rsvps/{rsvp}/hidden', [RsvpController::class, 'toggleHidden'])
        ->name('customer.invitation.rsvps.hidden');

    Route::post('auth/ping', function () {
        return response()->noContent();
    })->name('auth.ping')->middleware('throttle:ping');
});

require __DIR__.'/admin.php';
require __DIR__.'/auth.php';
