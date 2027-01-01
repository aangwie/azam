<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Utilitas redirect "kembali" yang aman dari open redirect.
 *
 * Laravel memakai header Referer lebih dulu saat menentukan halaman asal.
 * Nilai tersebut dikendalikan klien, sehingga harus dipastikan tetap menunjuk
 * ke host aplikasi sendiri sebelum dipakai pada Location header.
 */
class SafeRedirect
{
    /**
     * Tentukan URL tujuan "kembali" yang aman untuk request ini.
     */
    public static function backUrl(Request $request, ?string $fallback = null): string
    {
        $fallback ??= $request->user() !== null
            ? route('dashboard')
            : route('login');

        $candidates = [
            $request->headers->get('referer'),
            $request->hasSession() ? $request->session()->previousUrl() : null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && self::isSafe($candidate, $request)) {
                return $candidate;
            }
        }

        return $fallback;
    }

    /**
     * Pastikan URL tetap berada pada origin aplikasi yang sedang diakses.
     */
    public static function isSafe(string $url, Request $request): bool
    {
        $url = trim($url);

        if ($url === '' || str_contains($url, '\\') || preg_match('/[\r\n]/', $url)) {
            return false;
        }

        // Path relatif (mis. "/pencatatan") selalu same-origin. Tolak "//host"
        // dan "/\host" yang oleh browser diperlakukan sebagai URL absolut.
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//');
        }

        $parts = parse_url($url);

        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = $parts['port'] ?? null;

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if ($host !== strtolower($request->getHost())) {
            return false;
        }

        $expectedPort = $request->getPort();

        if ($port !== null && (int) $port !== (int) $expectedPort) {
            return false;
        }

        return true;
    }
}
