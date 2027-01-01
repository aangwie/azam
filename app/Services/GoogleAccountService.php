<?php

namespace App\Services;

use App\Models\User;
use App\Support\SecurityLogger;
use Illuminate\Support\Str;

class GoogleAccountService
{
    /**
     * Emails that are allowed to sign in using Google.
     *
     * @return list<string>
     */
    public function allowedEmails(): array
    {
        return collect(config('services.google.allowed_emails', []))
            ->filter()
            ->map(fn (string $email) => mb_strtolower(trim($email)))
            ->values()
            ->all();
    }

    /**
     * Find, link, or create a user for the given Google profile.
     *
     * Semua akun Google diizinkan masuk (tidak ada pembatasan email).
     * Akun baru otomatis dibuatkan dengan peran "user".
     *
     * Email WAJIB sudah diverifikasi oleh Google sebelum akun dapat dibuat
     * atau ditautkan ke akun lokal yang sudah ada. Bila akun lokal dengan
     * email tersebut sudah tertaut ke identitas Google lain (google_id berbeda),
     * login ditolak untuk mencegah pengambilalihan akun.
     */
    public function resolve(
        string $googleId,
        string $email,
        ?string $name = null,
        ?string $avatar = null,
        bool $emailVerified = false,
    ): ?User {
        if (! $emailVerified) {
            SecurityLogger::warning('auth.google.unverified_email', [
                'google_id' => $googleId,
            ]);

            return null;
        }

        $email = mb_strtolower(trim($email));
        $googleId = trim($googleId);

        if ($googleId === '' || $email === '') {
            return null;
        }

        // 1) Akun yang sudah tertaut ke identitas Google ini.
        $user = User::query()->where('google_id', $googleId)->first();

        // 2) Akun lokal dengan email yang sama (belum tertaut Google).
        if (! $user) {
            $user = User::query()->where('email', $email)->first();

            if ($user && filled($user->google_id) && $user->google_id !== $googleId) {
                SecurityLogger::warning('auth.google.account_conflict', [
                    'user_id' => $user->id,
                    'google_id' => $googleId,
                ]);

                return null;
            }

            if ($user) {
                SecurityLogger::warning('auth.google.linked_existing_account', [
                    'user_id' => $user->id,
                    'google_id' => $googleId,
                ]);
            }
        }

        if ($user) {
            $user->fill([
                'google_id' => $googleId,
                'avatar' => $avatar ?: $user->avatar,
            ]);

            if (blank($user->name)) {
                $user->name = $name ?: Str::before($email, '@');
            }

            if (blank($user->username)) {
                $user->username = $this->uniqueUsername($email);
            }

            if (blank($user->email_verified_at)) {
                $user->email_verified_at = now();
            }

            $user->save();

            return $user;
        }

        $user = User::query()->create([
            'name' => $name ?: Str::before($email, '@'),
            'username' => $this->uniqueUsername($email),
            'email' => $email,
            'google_id' => $googleId,
            'avatar' => $avatar,
            'password' => Str::random(32),
            'email_verified_at' => now(),
            'role' => User::ROLE_USER,
        ]);

        SecurityLogger::info('auth.google.account_created', [
            'user_id' => $user->id,
        ]);

        return $user;
    }

    /**
     * Build a unique username from the Google email address.
     */
    public function uniqueUsername(string $email): string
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
