<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InvitationPublicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group.
|
*/

Route::get('/', function () {
    return response()->json([
        'message' => 'Wedding Invitation API',
        'status' => 'ok',
    ]);
});

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::prefix('invitations')->group(function () {
    Route::get('/{slug}', [InvitationPublicController::class, 'show']);
    Route::get('/{slug}/guest/{code}', [InvitationPublicController::class, 'showGuest']);
    Route::post('/{slug}/rsvp', [InvitationPublicController::class, 'storeRsvp'])
        ->middleware('throttle:5,1');
});
