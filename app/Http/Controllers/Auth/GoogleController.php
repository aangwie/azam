<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    /**
     * Redirect the user to Google's authentication page.
     */
    public function redirect(): RedirectResponse
    {
        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return redirect()->route('login')->with(
                'error',
                'Login dengan Google belum dikonfigurasi. Lengkapi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET pada file .env terlebih dahulu.'
            );
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    /**
     * Handle the callback returned by Google.
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->with(
                'error',
                'Gagal masuk menggunakan Google. Silakan coba lagi.'
            );
        }

        $email = $googleUser->getEmail();

        if (blank($email)) {
            return redirect()->route('login')->with(
                'error',
                'Akun Google Anda tidak memberikan alamat email. Login dibatalkan.'
            );
        }

        $allowedEmails = collect(config('services.google.allowed_emails', []))
            ->filter()
            ->map(fn (string $allowed) => mb_strtolower($allowed))
            ->all();

        $user = User::query()
            ->where('google_id', $googleUser->getId())
            ->orWhere('email', $email)
            ->first();

        // Jika daftar email diizinkan kosong, Google hanya boleh dipakai untuk
        // menautkan akun yang sudah terdaftar (mencegah pendaftaran bebas).
        $emailAllowed = $allowedEmails === []
            ? $user !== null
            : in_array(mb_strtolower($email), $allowedEmails, true);

        if (! $emailAllowed) {
            return redirect()->route('login')->with(
                'error',
                $allowedEmails === []
                    ? 'Login Google belum diaktifkan. Tambahkan email Google Anda pada GOOGLE_ALLOWED_EMAILS di file .env, atau masuk menggunakan username dan password.'
                    : 'Akun Google '.$email.' tidak diizinkan untuk masuk ke aplikasi ini.'
            );
        }

        if ($user) {
            $user->fill([
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
            ]);

            if (blank($user->name)) {
                $user->name = $googleUser->getName() ?: Str::before($email, '@');
            }

            if (blank($user->username)) {
                $user->username = $this->uniqueUsername($email);
            }

            if (blank($user->email_verified_at)) {
                $user->email_verified_at = now();
            }

            $user->save();
        } else {
            $user = User::query()->create([
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'username' => $this->uniqueUsername($email),
                'email' => $email,
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'password' => Str::random(32),
                'email_verified_at' => now(),
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Build a unique username from the Google email address.
     */
    private function uniqueUsername(string $email): string
    {
        $base = Str::slug(Str::before($email, '@')) ?: 'pengguna';

        if (strlen($base) > 40) {
            $base = substr($base, 0, 40);
        }

        $username = $base;
        $suffix = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = $base.$suffix;
            $suffix++;
        }

        return $username;
    }
}
