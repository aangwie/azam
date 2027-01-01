<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Tambahkan header keamanan pada setiap response.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Buang Referer lintas-origin agar pemanggilan url()->previous()/back()
        // tidak pernah menjadi open redirect ke situs lain.
        $referer = $request->headers->get('referer');

        if (is_string($referer) && $referer !== '') {
            $host = parse_url($referer, PHP_URL_HOST);
            $isRelative = str_starts_with($referer, '/') && ! str_starts_with($referer, '//');

            if (! $isRelative && (is_string($host) && $host !== '' && strcasecmp($host, $request->getHost()) !== 0)) {
                $request->headers->remove('referer');
            }
        }

        $nonce = Vite::useCspNonce(Str::random(40));

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce));
        }

        return $response;
    }

    private function contentSecurityPolicy(string $nonce): string
    {
        $scriptSources = ["'self'", "'nonce-{$nonce}'"];
        $styleSources = ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com'];
        $connectSources = ["'self'"];
        $fontSources = ["'self'", 'data:', 'https://fonts.gstatic.com'];

        // Vite dev server (hanya saat `npm run dev` di lingkungan lokal).
        $hotFile = public_path('hot');

        if (is_file($hotFile)) {
            $hotUrl = trim((string) file_get_contents($hotFile));

            if (preg_match('#^https?://[^\s]+$#i', $hotUrl) === 1) {
                $parts = parse_url($hotUrl);

                if (is_array($parts) && isset($parts['host'])) {
                    $origin = ($parts['scheme'] ?? 'http').'://'.$parts['host']
                        .(isset($parts['port']) ? ':'.$parts['port'] : '');
                    $wsOrigin = (($parts['scheme'] ?? 'http') === 'https' ? 'wss' : 'ws').'://'
                        .$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

                    $scriptSources[] = $origin;
                    $styleSources[] = $origin;
                    $connectSources[] = $origin;
                    $connectSources[] = $wsOrigin;
                }
            }
        }

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            'script-src '.implode(' ', array_unique($scriptSources)),
            'style-src '.implode(' ', array_unique($styleSources)),
            'img-src '.implode(' ', ["'self'", 'data:', 'https:']),
            'font-src '.implode(' ', array_unique($fontSources)),
            'connect-src '.implode(' ', array_unique($connectSources)),
        ]);
    }
}
