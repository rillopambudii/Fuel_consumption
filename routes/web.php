<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Landing page (halaman depan publik).
Route::get('/', fn () => view('landing'))->name('home');

// Autentikasi sederhana.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Modul Fuel Telemetry Dashboard.
require __DIR__.'/fuel.php';
