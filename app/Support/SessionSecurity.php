<?php

namespace App\Support;

/**
 * Helper konfigurasi keamanan sesi.
 *
 * Dipisahkan dari `config/session.php` agar logikanya dapat diuji langsung.
 */
class SessionSecurity
{
    /**
     * Tentukan flag "secure" pada cookie sesi.
     *
     * Nilai `null` berarti Laravel/Symfony mendeteksinya otomatis dari request
     * (Secure hanya aktif pada HTTPS). Nilai eksplisit `true` diabaikan ketika
     * APP_URL memakai HTTP karena browser tidak akan pernah mengirim cookie
     * Secure lewat koneksi tidak terenkripsi: sesi hilang dan setiap POST
     * berakhir dengan 419 Page Expired.
     *
     * @param  mixed  $configured  Nilai SESSION_SECURE_COOKIE (bool|null|string)
     */
    public static function secureCookieFlag(mixed $configured, string $appUrl): ?bool
    {
        $flag = self::toBoolean($configured);

        if ($flag === true && str_starts_with(strtolower(trim($appUrl)), 'http://')) {
            return null;
        }

        return $flag;
    }

    /**
     * Ubah nilai env menjadi boolean, atau null bila tidak ditentukan.
     */
    private static function toBoolean(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim((string) $value));

        if ($normalized === '') {
            return null;
        }

        return match ($normalized) {
            'true', '1', 'yes', 'on' => true,
            'false', '0', 'no', 'off' => false,
            default => null,
        };
    }
}
