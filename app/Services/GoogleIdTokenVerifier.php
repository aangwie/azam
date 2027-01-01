<?php

namespace App\Services;

use App\Exceptions\InvalidGoogleTokenException;
use Illuminate\Support\Facades\Http;
use Throwable;

class GoogleIdTokenVerifier
{
    /**
     * The endpoint used to validate a Google ID token.
     */
    private const TOKEN_INFO_ENDPOINT = 'https://www.googleapis.com/oauth2/v3/tokeninfo';

    /**
     * Verify a Google ID token and return its payload.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidGoogleTokenException
     */
    public function verify(string $idToken): array
    {
        $clientId = (string) config('services.google.client_id');

        if ($clientId === '') {
            throw InvalidGoogleTokenException::because('Login Google belum dikonfigurasi pada server.');
        }

        if (strlen($idToken) > 4096) {
            throw InvalidGoogleTokenException::because('Token Google tidak valid atau sudah kedaluwarsa.');
        }

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->get(self::TOKEN_INFO_ENDPOINT, ['id_token' => $idToken]);
        } catch (Throwable $e) {
            report($e);

            throw InvalidGoogleTokenException::because('Tidak dapat memverifikasi token Google. Silakan coba lagi.');
        }

        if (! $response->successful()) {
            throw InvalidGoogleTokenException::because('Token Google tidak valid atau sudah kedaluwarsa.');
        }

        /** @var array<string, mixed> $payload */
        $payload = $response->json();

        if (! is_array($payload)) {
            throw InvalidGoogleTokenException::because('Token Google tidak valid atau sudah kedaluwarsa.');
        }

        $audience = (string) ($payload['aud'] ?? '');
        $issuer = (string) ($payload['iss'] ?? '');
        $emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $expiresAt = $payload['exp'] ?? null;

        if (! hash_equals($clientId, $audience)) {
            throw InvalidGoogleTokenException::because('Token Google tidak ditujukan untuk aplikasi ini.');
        }

        if (! in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true)) {
            throw InvalidGoogleTokenException::because('Penerbit token Google tidak dikenali.');
        }

        if (! is_numeric($expiresAt) || (int) $expiresAt <= time()) {
            throw InvalidGoogleTokenException::because('Token Google tidak valid atau sudah kedaluwarsa.');
        }

        if (! $emailVerified) {
            throw InvalidGoogleTokenException::because('Email Google Anda belum terverifikasi.');
        }

        if (blank($payload['sub'] ?? null) || blank($payload['email'] ?? null)) {
            throw InvalidGoogleTokenException::because('Token Google tidak memuat data akun yang lengkap.');
        }

        return $payload;
    }
}
