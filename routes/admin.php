<?php

// Feature routes: Admin — apps registry, teams, settings, API tokens, notifications.
// OWNER: Worker 4 (Dashboard + Apps Registry + Teams + Settings + API Tokens + Demo Data).

use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\AppsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TeamController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // Apps / connectors registry.
    Route::get('/apps', [AppsController::class, 'index'])->name('apps.index');

    // Teams & roles (admin only).
    Route::get('/teams', [TeamController::class, 'index'])->middleware('role:admin')->name('teams.index');
    Route::post('/teams/{user}/role', [TeamController::class, 'updateRole'])->middleware('role:admin')->name('teams.role');

    // Settings (admin only).
    Route::get('/settings', [SettingsController::class, 'index'])->middleware('role:admin')->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'update'])->middleware('role:admin')->name('settings.update');
    Route::post('/settings/rotate-webhook-secret', [SettingsController::class, 'rotateWebhookSecret'])
        ->middleware('role:admin')->name('settings.rotate-webhook-secret');

    // API tokens (admin + editor; admin sees all, others see their own).
    Route::get('/settings/tokens', [ApiTokenController::class, 'index'])->middleware('role:admin,editor')->name('tokens.index');
    Route::post('/settings/tokens', [ApiTokenController::class, 'store'])->middleware('role:admin,editor')->name('tokens.store');
    Route::delete('/settings/tokens/{token}', [ApiTokenController::class, 'destroy'])->middleware('role:admin,editor')->name('tokens.destroy');

    // Notifications.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

// API trigger endpoint — bearer-token only, NO web auth/session and NO CSRF.
Route::post('/api/workflows/{workflow}/run', [ApiTokenController::class, 'trigger'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('api.workflows.run');
