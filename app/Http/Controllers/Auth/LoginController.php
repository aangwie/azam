<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Maximum login attempts before the user is temporarily locked out.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * Bcrypt hash yang dipakai untuk menyamakan waktu respons ketika username
     * tidak ditemukan, sehingga keberadaan akun tidak bocor lewat timing.
     */
    private const DUMMY_HASH = '$2y$12$M9qKnG719VFnsSsEf2Lw6.CpU1Ew15S9dVWPDtS0IjfGbubOHnhr6';

    /**
     * Show the login form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate the user using username and password.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username terlalu panjang.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $throttleKey = Str::lower($credentials['username']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            SecurityLogger::warning('auth.login_throttled', [
                'username' => $credentials['username'],
                'guard' => 'web',
            ]);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = User::query()->where('username', $credentials['username'])->first();
        $hash = $user?->password ?? self::DUMMY_HASH;
        $passwordMatches = Hash::check($credentials['password'], $hash);

        if (! $user || ! $passwordMatches) {
            RateLimiter::hit($throttleKey, 60);

            SecurityLogger::warning('auth.login_failed', [
                'username' => $credentials['username'],
                'guard' => 'web',
            ]);

            throw ValidationException::withMessages([
                'username' => 'Username atau password yang Anda masukkan salah.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        SecurityLogger::info('auth.login', [
            'user_id' => $user->id,
            'guard' => 'web',
        ]);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Log the user out of the application.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $userId = $request->user()?->id;

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($userId !== null) {
            SecurityLogger::info('auth.logout', [
                'user_id' => $userId,
                'guard' => 'web',
            ]);
        }

        return redirect()->route('login')->with('success', 'Anda berhasil keluar. Sampai jumpa!');
    }
}
