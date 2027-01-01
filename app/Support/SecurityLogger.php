<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Penulis log khusus peristiwa keamanan.
 *
 * Peristiwa ditulis ke channel `security` (storage/logs/security.log) agar
 * mudah dipantau terpisah dari log aplikasi biasa. Jangan pernah menulis
 * password, token, kode handoff, atau isi header Authorization ke log.
 */
class SecurityLogger
{
    /**
     * Catat peristiwa yang perlu perhatian (login gagal, penolakan, perubahan admin).
     *
     * @param  array<string, mixed>  $context
     */
    public static function warning(string $event, array $context = []): void
    {
        self::write('warning', $event, $context);
    }

    /**
     * Catat peristiwa keamanan informasional (login berhasil, logout).
     *
     * @param  array<string, mixed>  $context
     */
    public static function info(string $event, array $context = []): void
    {
        self::write('info', $event, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function write(string $level, string $event, array $context): void
    {
        $context['ip'] ??= request()->ip();

        try {
            Log::channel('security')->{$level}($event, $context);
        } catch (Throwable) {
            // Logging keamanan tidak boleh membuat request gagal.
        }
    }
}
