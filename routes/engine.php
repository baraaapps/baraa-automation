<?php

use App\Http\Controllers\DemoEventController;
use App\Http\Controllers\RunController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Feature routes: Execution engine — manual runs, webhooks, run history.
// OWNER: Engine worker (Worker 3).

// Webhook entry point — NO auth; the key is the credential.
Route::post('/webhooks/{key}', [WebhookController::class, 'handle'])->name('webhooks.handle');

Route::middleware(['auth', 'role:admin,editor'])->group(function () {
    // Manual run.
    Route::post('/workflows/{workflow}/run', [RunController::class, 'run'])->name('workflows.run');

    // Demo events (internal event triggers).
    Route::get('/demo/events', [DemoEventController::class, 'index'])->name('demo.events');
    Route::post('/demo/events/fire', [DemoEventController::class, 'fire'])->name('demo.events.fire');
});

Route::middleware('auth')->group(function () {
    Route::get('/runs', [RunController::class, 'index'])->name('runs.index');
    Route::get('/runs/{run}', [RunController::class, 'show'])->name('runs.show');
});
