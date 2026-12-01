<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\GoogleAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class GoogleController extends Controller
{
    /**
     * Redirect the user to Google's authentication page.
     */
    public function redirect(Request $request): RedirectResponse|Response
    {
        // Login dari aplikasi Android saat browser sudah punya sesi web:
        // tidak perlu ke Google lagi, langsung kirim kode handoff.
        if ($request->user() !== null && $this->isMobileHandoff($request)) {
            return $this->respondWithHandoff($request, $request->user());
        }

        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            if ($this->isMobileHandoff($request)) {
                return $this->mobileError('Login Google belum dikonfigurasi pada server.');
            }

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
    public function callback(Request $request, GoogleAccountService $accounts): RedirectResponse|Response
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            if ($this->isMobileHandoff($request)) {
                return $this->mobileError('Gagal masuk menggunakan Google. Silakan coba lagi.');
            }

            return redirect()->route('login')->with(
                'error',
                'Gagal masuk menggunakan Google. Silakan coba lagi.'
            );
        }

        $email = $googleUser->getEmail();

        if (blank($email)) {
            if ($this->isMobileHandoff($request)) {
                return $this->mobileError('Akun Google Anda tidak memberikan alamat email.');
            }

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
            if ($this->isMobileHandoff($request)) {
                return $this->mobileError('Gagal menyiapkan akun Google Anda. Silakan coba lagi.');
            }

            return redirect()->route('login')->with(
                'error',
                'Gagal menyiapkan akun Google Anda. Silakan coba lagi.'
            );
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        // Login Google yang dimulai dari aplikasi Android: kirim kode sekali
        // pakai lewat deep link agar aplikasi bisa menukarnya dengan token API.
        if ($this->isMobileHandoff($request)) {
            return $this->respondWithHandoff($request, $user);
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Determine whether the request comes from the Android app.
     */
    private function isMobileHandoff(Request $request): bool
    {
        return (string) $request->query('mobile', '') !== '';
    }

    /**
     * Issue a single-use code and return the page that opens the Android app.
     */
    private function respondWithHandoff(Request $request, User $user): Response
    {
        $code = Str::random(64);
        $device = $this->deviceName($request);

        Cache::put(
            self::cacheKey($code),
            ['user_id' => $user->id, 'device_name' => $device],
            now()->addMinutes(5),
        );

        $deepLink = 'azam://auth/callback?'.http_build_query([
            'code' => $code,
            'device' => $device,
        ]);

        return response()
            ->view('auth.bridge', ['deepLink' => $deepLink])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Return an error page that hands the failure back to the Android app.
     */
    private function mobileError(string $message): Response
    {
        $deepLink = 'azam://auth/callback?'.http_build_query(['error' => $message]);

        return response()
            ->view('auth.bridge', ['deepLink' => $deepLink, 'error' => $message])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Normalise the device name sent by the Android app.
     */
    private function deviceName(Request $request): string
    {
        $device = preg_replace('/[^A-Za-z0-9 _.\-]/', '', (string) $request->query('device', '')) ?: 'android';

        return substr($device, 0, 100);
    }

    /**
     * Exchange a short-lived handoff code (issued to the Android app after the
     * browser based Google login) for a Sanctum API token.
     */
    public function exchange(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'code.required' => 'Kode login wajib dikirim.',
        ]);

        $record = Cache::pull($this->cacheKey($validated['code']));

        if (! is_array($record) || blank($record['user_id'] ?? null)) {
            return response()->json([
                'message' => 'Kode login tidak valid atau sudah kedaluwarsa. Silakan ulangi login dengan Google.',
            ], 422);
        }

        $user = User::query()->find($record['user_id']);

        if (! $user) {
            return response()->json([
                'message' => 'Akun tidak ditemukan. Silakan ulangi login dengan Google.',
            ], 422);
        }

        $token = $user->createToken($validated['device_name'] ?? 'android')->plainTextToken;

        return response()->json([
            'message' => 'Berhasil masuk dengan Google.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => (new UserResource($user))->resolve($request),
            ],
        ]);
    }

    /**
     * Build the cache key for a handoff code.
     */
    public static function cacheKey(string $code): string
    {
        return 'google-mobile-handoff:'.$code;
    }
}
