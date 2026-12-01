<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/pencatatan', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/pencatatan', [TransactionController::class, 'store'])->name('transactions.store');
    Route::put('/pencatatan/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/pencatatan/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/pengaturan/github', [SettingsController::class, 'save'])->name('settings.save');
    Route::post('/pengaturan/update', [SettingsController::class, 'updateApplication'])->name('settings.update');
    Route::post('/pengaturan/migrate', [SettingsController::class, 'migrate'])->name('settings.migrate');
    Route::post('/pengaturan/clear-cache', [SettingsController::class, 'clearCache'])->name('settings.clear-cache');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
