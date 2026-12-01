<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InvitationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\TemplateTierController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role.admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::get('templates/create', [TemplateController::class, 'create'])->name('templates.create');
    Route::post('templates', [TemplateController::class, 'store'])->name('templates.store');
    Route::get('templates/{template}/edit', [TemplateController::class, 'edit'])->name('templates.edit');
    Route::put('templates/{template}', [TemplateController::class, 'update'])->name('templates.update');
    Route::delete('templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');

    Route::get('tiers', [TemplateTierController::class, 'index'])->name('tiers.index');
    Route::get('tiers/create', [TemplateTierController::class, 'create'])->name('tiers.create');
    Route::post('tiers', [TemplateTierController::class, 'store'])->name('tiers.store');
    Route::get('tiers/{tier}/edit', [TemplateTierController::class, 'edit'])->name('tiers.edit');
    Route::put('tiers/{tier}', [TemplateTierController::class, 'update'])->name('tiers.update');
    Route::delete('tiers/{tier}', [TemplateTierController::class, 'destroy'])->name('tiers.destroy');

    Route::get('invitations', [InvitationController::class, 'index'])->name('invitations.index');
    Route::get('invitations/{invitation}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::put('invitations/{invitation}/publish', [InvitationController::class, 'setPublish'])
        ->name('invitations.publish');
    Route::put('invitations/{invitation}/rsvps/{rsvp}/hidden', [InvitationController::class, 'toggleWish'])
        ->name('invitations.rsvps.hidden');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::put('users/{user}/status', [UserController::class, 'setStatus'])->name('users.status');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::put('orders/{order}/status', [OrderController::class, 'setStatus'])
        ->name('orders.status');

    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});
