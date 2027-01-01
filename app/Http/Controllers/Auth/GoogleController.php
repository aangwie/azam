<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\GoogleAccountService;
use App\Support\SecurityLogger;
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
     * Session key that remembers a login started from the Android app.
     *
     * Parameter `?mobile=android` TIDAK ikut kembali dari Google karena
     * `redirect_uri` yang dikirim Socialite persis sama dengan
     * `services.google.redirect` (tanpa query string). Karena itu niat handoff
     * disimpan di session agar tetap terbaca pada request callback.
     */
    public const MOBILE_HANDOFF_SESSION_KEY = 'google.mobile_handoff';

    /**
     * Deep link scheme and Android package used to return to the app.
     */
    public const MOBILE_SCHEME = 'azam';

    public const MOBILE_PACKAGE = 'com.billnesia.azam';

    /**
     * Redirect the user to Google's authentication page.
     */
    public function redirect(Request $request): RedirectResponse|Response
    {
        $mobileHandoff = $this->requestedMobileHandoff($request);

        if ($mobileHandoff !== null) {
            $request->session()->put(self::MOBILE_HANDOFF_SESSION_KEY, $mobileHandoff);
        }

        // Login dari aplikasi Android saat browser sudah punya sesi web:
        // tidak perlu ke Google lagi, langsung kirim kode handoff.
        if ($mobileHandoff !== null && $request->user() !== null) {
            $request->session()->forget(self::MOBILE_HANDOFF_SESSION_KEY);

            return $this->respondWithHandoff(
                $request->user(),
                $mobileHandoff['device'],
                $mobileHandoff['code_challenge'] ?? null,
            );
        }

        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            if ($mobileHandoff !== null) {
                $request->session()->forget(self::MOBILE_HANDOFF_SESSION_KEY);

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
        // Dibaca lebih awal karena sesi di-regenerate setelah login berhasil.
        $mobileHandoff = $this->pullMobileHandoff($request);
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);
            SecurityLogger::warning('auth.google.callback_failed', [
                'reason' => 'exception',
            ]);

            if ($mobileHandoff !== null) {
                return $this->mobileError('Gagal masuk menggunakan Google. Silakan coba lagi.');
            }

            return redirect()->route('login')->with(
                'error',
                'Gagal masuk menggunakan Google. Silakan coba lagi.'
            );
        }

        $email = $googleUser->getEmail();
        $rawUser = $googleUser->getRaw();
        $emailVerified = filter_var($rawUser['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (blank($email)) {
            SecurityLogger::warning('auth.google.missing_email');

            if ($mobileHandoff !== null) {
                return $this->mobileError('Akun Google Anda tidak memberikan alamat email.');
            }

            return redirect()->route('login')->with(
                'error',
                'Akun Google Anda tidak memberikan alamat email. Login dibatalkan.'
            );
        }

        if (! $emailVerified) {
            SecurityLogger::warning('auth.google.unverified_email');

            if ($mobileHandoff !== null) {
                return $this->mobileError('Email akun Google Anda belum terverifikasi.');
            }

            return redirect()->route('login')->with(
                'error',
                'Email akun Google Anda belum terverifikasi. Login dibatalkan.'
            );
        }

        $user = $accounts->resolve(
            (string) $googleUser->getId(),
            $email,
            $googleUser->getName(),
            $googleUser->getAvatar(),
            $emailVerified,
        );

        if (! $user) {
            if ($mobileHandoff !== null) {
                return $this->mobileError('Gagal menyiapkan akun Google Anda. Silakan coba lagi.');
            }

            return redirect()->route('login')->with(
                'error',
                'Gagal menyiapkan akun Google Anda. Silakan coba lagi.'
            );
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        SecurityLogger::info('auth.google.login', [
            'user_id' => $user->id,
            'guard' => 'web',
        ]);

        // Login Google yang dimulai dari aplikasi Android: kirim kode sekali
        // pakai lewat deep link agar aplikasi bisa menukarnya dengan token API.
        if ($mobileHandoff !== null) {
            return $this->respondWithHandoff(
                $user,
                $mobileHandoff['device'],
                $mobileHandoff['code_challenge'] ?? null,
            );
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Read the handoff intent sent by the Android app via query string.
     *
     * @return array{device: string, code_challenge?: string}|null
     */
    private function requestedMobileHandoff(Request $request): ?array
    {
        if ((string) $request->query('mobile', '') === '') {
            return null;
        }

        $handoff = ['device' => $this->deviceName($request)];

        $challenge = trim((string) $request->query('code_challenge', ''));
        $method = strtoupper(trim((string) $request->query('code_challenge_method', 'S256')));

        if ($challenge !== '' && $method === 'S256' && $this->isValidCodeChallenge($challenge)) {
            $handoff['code_challenge'] = $challenge;
        }

        return $handoff;
    }

    /**
     * Read and clear the stored handoff intent.
     *
     * @return array{device: string, code_challenge?: string}|null
     */
    private function pullMobileHandoff(Request $request): ?array
    {
        $stored = $request->session()->pull(self::MOBILE_HANDOFF_SESSION_KEY);

        if (is_array($stored)) {
            $handoff = ['device' => (string) ($stored['device'] ?? 'android')];
            $challenge = (string) ($stored['code_challenge'] ?? '');

            if ($challenge !== '' && $this->isValidCodeChallenge($challenge)) {
                $handoff['code_challenge'] = $challenge;
            }

            return $handoff;
        }

        // Cadangan bila query string ternyata dipertahankan (mis. redirect_uri
        // kustom yang sudah menyertakan parameter mobile).
        return $this->requestedMobileHandoff($request);
    }

    /**
     * Issue a single-use code bound to the app's PKCE code challenge and
     * return the page that opens the Android app.
     */
    private function respondWithHandoff(User $user, ?string $device = null, ?string $codeChallenge = null): Response
    {
        $code = Str::random(64);
        $device = $this->normalizeDevice($device);

        Cache::put(
            self::cacheKey($code),
            [
                'user_id' => $user->id,
                'device_name' => $device,
                'code_challenge' => $codeChallenge,
            ],
            now()->addMinutes(5),
        );

        SecurityLogger::info('auth.google.handoff_issued', [
            'user_id' => $user->id,
            'device' => $device,
            'pkce' => $codeChallenge !== null,
        ]);

        return $this->bridgeResponse(http_build_query(['code' => $code, 'device' => $device]));
    }

    /**
     * Return an error page that hands the failure back to the Android app.
     */
    private function mobileError(string $message): Response
    {
        return $this->bridgeResponse(http_build_query(['error' => $message]), $message);
    }

    /**
     * Render the page that hands control back to the Android app.
     */
    private function bridgeResponse(string $query, ?string $error = null): Response
    {
        // Chrome mengabaikan navigasi otomatis ke skema kustom, tetapi mengenali
        // skema `intent://` dengan package eksplisit sehingga aplikasi langsung
        // dibuka tanpa dialog pemilihan.
        $intentLink = 'intent://auth/callback?'.$query
            .'#Intent;scheme='.self::MOBILE_SCHEME
            .';package='.self::MOBILE_PACKAGE
            .';end';

        return response()
            ->view('auth.bridge', [
                'deepLink' => self::MOBILE_SCHEME.'://auth/callback?'.$query,
                'intentLink' => $intentLink,
                'error' => $error,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Normalise the device name sent by the Android app.
     */
    private function deviceName(Request $request): string
    {
        return $this->normalizeDevice((string) $request->query('device', ''));
    }

    /**
     * Keep only characters that are safe inside a query string.
     */
    private function normalizeDevice(?string $device): string
    {
        $clean = preg_replace('/[^A-Za-z0-9 _.\-]/', '', (string) $device) ?: 'android';

        return substr($clean, 0, 100);
    }

    /**
     * PKCE S256 challenge is base64url(sha256(verifier)) without padding.
     */
    private function isValidCodeChallenge(string $challenge): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{43,128}$/', $challenge) === 1;
    }

    /**
     * Exchange a short-lived handoff code (issued to the Android app after the
     * browser based Google login) for a Sanctum API token.
     *
     * Kode terikat pada PKCE code_verifier yang hanya disimpan di dalam aplikasi
     * Android, sehingga aplikasi lain yang membajak deep link `azam://` tidak
     * dapat menukar kode menjadi token.
     */
    public function exchange(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255'],
            'code_verifier' => ['required', 'string', 'min:43', 'max:128', 'regex:/^[A-Za-z0-9._~-]+$/'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'code.required' => 'Kode login wajib dikirim.',
            'code_verifier.required' => 'Verifikasi PKCE wajib dikirim.',
            'code_verifier.regex' => 'Format verifikasi PKCE tidak valid.',
        ]);

        $record = Cache::pull($this->cacheKey($validated['code']));

        if (! is_array($record) || blank($record['user_id'] ?? null)) {
            SecurityLogger::warning('auth.google.handoff_invalid', [
                'reason' => 'not_found_or_reused',
            ]);

            return response()->json([
                'message' => 'Kode login tidak valid atau sudah kedaluwarsa. Silakan ulangi login dengan Google.',
            ], 422);
        }

        $challenge = (string) ($record['code_challenge'] ?? '');
        $expected = rtrim(strtr(base64_encode(hash('sha256', $validated['code_verifier'], true)), '+/', '-_'), '=');

        if ($challenge === '' || ! hash_equals($challenge, $expected)) {
            SecurityLogger::warning('auth.google.handoff_pkce_failed', [
                'user_id' => $record['user_id'] ?? null,
            ]);

            return response()->json([
                'message' => 'Verifikasi login gagal. Silakan ulangi login dengan Google.',
            ], 422);
        }

        $user = User::query()->find($record['user_id']);

        if (! $user) {
            return response()->json([
                'message' => 'Akun tidak ditemukan. Silakan ulangi login dengan Google.',
            ], 422);
        }

        $deviceName = $validated['device_name']
            ?? (string) ($record['device_name'] ?? 'android');

        $token = $user->createToken($deviceName)->plainTextToken;

        SecurityLogger::info('auth.google.handoff_exchanged', [
            'user_id' => $user->id,
            'device' => $deviceName,
        ]);

        return response()->json([
            'message' => 'Berhasil masuk dengan Google.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => (new UserResource($user))->resolve($request),
            ],
        ], 200, ['Cache-Control' => 'no-store']);
    }

    /**
     * Build the cache key for a handoff code.
     */
    public static function cacheKey(string $code): string
    {
        return 'google-mobile-handoff:'.$code;
    }
}
