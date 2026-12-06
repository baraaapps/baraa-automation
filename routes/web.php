<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Feature route files (owned by parallel workers — do not edit here):
require __DIR__.'/workflows.php';
require __DIR__.'/engine.php';
require __DIR__.'/admin.php';

// Dashboard (home) — auth required.
Route::get('/', function () {
    return view('home');
})->middleware('auth')->name('home');

// Auth (guest only for login pages).
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
