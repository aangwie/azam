<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InvalidGoogleTokenException;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\GoogleAccountService;
use App\Services\GoogleIdTokenVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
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

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'username' => 'Username atau password yang Anda masukkan salah.',
            ]);
        }

        $token = $user->createToken($credentials['device_name'] ?? 'android')->plainTextToken;

        return response()->json([
            'message' => 'Berhasil masuk.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => (new UserResource($user))->resolve($request),
            ],
        ]);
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
            'id_token' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'id_token.required' => 'Token Google wajib dikirim.',
        ]);

        try {
            $payload = $verifier->verify($validated['id_token']);
        } catch (InvalidGoogleTokenException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $email = (string) $payload['email'];

        $user = $accounts->resolve(
            (string) $payload['sub'],
            $email,
            isset($payload['name']) ? (string) $payload['name'] : null,
            isset($payload['picture']) ? (string) $payload['picture'] : null,
        );

        if (! $user) {
            $message = $accounts->allowedEmails() === []
                ? 'Login Google belum diaktifkan pada server. Hubungi administrator.'
                : 'Akun Google '.$email.' tidak diizinkan untuk masuk ke aplikasi ini.';

            return response()->json(['message' => $message], 403);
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
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Anda berhasil keluar.']);
    }
}
