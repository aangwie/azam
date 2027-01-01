<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InvalidGoogleTokenException;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\GoogleAccountService;
use App\Services\GoogleIdTokenVerifier;
use App\Support\SecurityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Bcrypt hash untuk menyamakan waktu respons ketika username tidak ada.
     */
    private const DUMMY_HASH = '$2y$12$M9qKnG719VFnsSsEf2Lw6.CpU1Ew15S9dVWPDtS0IjfGbubOHnhr6';

    /**
     * Authenticate a user with username and password.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username terlalu panjang.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::query()->where('username', $credentials['username'])->first();
        $hash = $user?->password ?? self::DUMMY_HASH;
        $passwordMatches = Hash::check($credentials['password'], $hash);

        if (! $user || ! $passwordMatches) {
            SecurityLogger::warning('auth.api.login_failed', [
                'username' => $credentials['username'],
                'guard' => 'api',
            ]);

            throw ValidationException::withMessages([
                'username' => 'Username atau password yang Anda masukkan salah.',
            ]);
        }

        $token = $user->createToken($credentials['device_name'] ?? 'android')->plainTextToken;

        SecurityLogger::info('auth.api.login', [
            'user_id' => $user->id,
            'guard' => 'api',
            'device' => $credentials['device_name'] ?? 'android',
        ]);

        return response()->json([
            'message' => 'Berhasil masuk.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => (new UserResource($user))->resolve($request),
            ],
        ], 200, ['Cache-Control' => 'no-store']);
    }

    /**
     * Authenticate a user with a Google ID token from the Android app.
     */
    public function google(
        Request $request,
        GoogleIdTokenVerifier $verifier,
        GoogleAccountService $accounts,
    ): JsonResponse {
        $validated = $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'id_token.required' => 'Token Google wajib dikirim.',
        ]);

        try {
            $payload = $verifier->verify($validated['id_token']);
        } catch (InvalidGoogleTokenException $e) {
            SecurityLogger::warning('auth.api.google_failed', [
                'reason' => $e->getMessage(),
            ]);

            return response()->json(['message' => $e->getMessage()], 422);
        }

        $email = (string) $payload['email'];

        $user = $accounts->resolve(
            (string) $payload['sub'],
            $email,
            isset($payload['name']) ? (string) $payload['name'] : null,
            isset($payload['picture']) ? (string) $payload['picture'] : null,
            true,
        );

        if (! $user) {
            return response()->json([
                'message' => 'Gagal menyiapkan akun Google Anda. Silakan coba lagi.',
            ], 403);
        }

        $token = $user->createToken($validated['device_name'] ?? 'android')->plainTextToken;

        SecurityLogger::info('auth.api.google_login', [
            'user_id' => $user->id,
            'device' => $validated['device_name'] ?? 'android',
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
     * Return the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => (new UserResource($request->user()))->resolve($request),
        ]);
    }

    /**
     * Revoke the token used for the current request.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        SecurityLogger::info('auth.api.logout', [
            'user_id' => $user->id,
            'guard' => 'api',
        ]);

        return response()->json(['message' => 'Anda berhasil keluar.']);
    }
}
