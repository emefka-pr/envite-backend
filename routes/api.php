<?php

use App\Http\Controllers\Api\InvitationPublicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Only the public invitation endpoints live here: the invitation frontend
| (Astro) calls them without authentication. Dashboard and admin screens are
| Inertia pages, so no token-auth API is exposed.
|
*/

Route::get('/', function () {
    return response()->json([
        'message' => 'Wedding Invitation API',
        'status' => 'ok',
    ]);
});

Route::prefix('invitations')->group(function () {
    Route::get('/{slug}', [InvitationPublicController::class, 'show'])
        ->middleware('throttle:invitation-public');
    Route::get('/{slug}/guest/{code}', [InvitationPublicController::class, 'showGuest'])
        ->middleware('throttle:invitation-public');
    Route::get('/{slug}/wishes', [InvitationPublicController::class, 'showWishes'])
        ->middleware('throttle:invitation-public');
    Route::post('/{slug}/rsvp', [InvitationPublicController::class, 'storeRsvp'])
        ->middleware('throttle:rsvp');
    Route::post('/{slug}/opened', [InvitationPublicController::class, 'opened'])
        ->middleware('throttle:opened');
});
