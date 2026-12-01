<?php

namespace App\Services;

use App\Models\User;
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
     * Returns null when the Google account is not allowed to sign in.
     */
    public function resolve(string $googleId, string $email, ?string $name = null, ?string $avatar = null): ?User
    {
        $email = mb_strtolower(trim($email));

        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        $allowedEmails = $this->allowedEmails();

        // Jika daftar email diizinkan kosong, Google hanya boleh dipakai untuk
        // menautkan akun yang sudah terdaftar (mencegah pendaftaran bebas).
        $allowed = $allowedEmails === []
            ? $user !== null
            : in_array($email, $allowedEmails, true);

        if (! $allowed) {
            return null;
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

        return User::query()->create([
            'name' => $name ?: Str::before($email, '@'),
            'username' => $this->uniqueUsername($email),
            'email' => $email,
            'google_id' => $googleId,
            'avatar' => $avatar,
            'password' => Str::random(32),
            'email_verified_at' => now(),
        ]);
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
