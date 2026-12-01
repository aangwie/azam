<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\GoogleAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
    public function callback(Request $request, GoogleAccountService $accounts): RedirectResponse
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

        $user = $accounts->resolve(
            (string) $googleUser->getId(),
            $email,
            $googleUser->getName(),
            $googleUser->getAvatar(),
        );

        if (! $user) {
            $allowedEmails = $accounts->allowedEmails();

            return redirect()->route('login')->with(
                'error',
                $allowedEmails === []
                    ? 'Login Google belum diaktifkan. Tambahkan email Google Anda pada GOOGLE_ALLOWED_EMAILS di file .env, atau masuk menggunakan username dan password.'
                    : 'Akun Google '.$email.' tidak diizinkan untuk masuk ke aplikasi ini.'
            );
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
