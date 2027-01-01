<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Endpoint untuk menyegarkan token CSRF tanpa memuat ulang halaman. Berguna
// ketika sesi diperpanjang atau halaman dibuka kembali dari cache browser.
Route::get('/csrf-token', fn () => response()
    ->json(['token' => csrf_token()])
    ->header('Cache-Control', 'no-store, no-cache, must-revalidate'))
    ->middleware('throttle:60,1')
    ->name('csrf.token');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// Rute Google berada di luar grup "guest" agar login dari aplikasi Android tetap
// berjalan walaupun browser sudah memiliki sesi login versi web.
Route::get('/auth/google', [GoogleController::class, 'redirect'])->middleware('throttle:30,1')->name('auth.google');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:30,1')->name('auth.google.callback');

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/pencatatan', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/pencatatan', [TransactionController::class, 'store'])->name('transactions.store');
    Route::put('/pencatatan/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/pencatatan/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    Route::middleware('admin')->group(function () {
        Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/pengaturan/github', [SettingsController::class, 'save'])->name('settings.save');
        Route::post('/pengaturan/update', [SettingsController::class, 'updateApplication'])->name('settings.update');
        Route::post('/pengaturan/migrate', [SettingsController::class, 'migrate'])->name('settings.migrate');
        Route::post('/pengaturan/clear-cache', [SettingsController::class, 'clearCache'])->name('settings.clear-cache');

        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
