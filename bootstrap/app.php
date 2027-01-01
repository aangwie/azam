<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Support\SafeRedirect;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(fn () => route('login'));

        // Header keamanan + CSP nonce untuk seluruh response.
        $middleware->append(SecurityHeaders::class);

        // Deteksi HTTPS (dan flag "secure" pada cookie sesi) harus tetap benar
        // ketika aplikasi berada di balik proxy/CDN seperti Cloudflare.
        // X-Forwarded-Prefix sengaja tidak dipercaya agar URL yang dihasilkan
        // tidak dapat dibelokkan ke host/path lain.
        $trustedProxies = env('TRUSTED_PROXIES');
        $trustedHeaders = Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_AWS_ELB;

        if (is_string($trustedProxies) && $trustedProxies !== '') {
            $middleware->trustProxies(
                at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)),
                headers: $trustedHeaders,
            );
        } elseif (env('APP_ENV') === 'production') {
            $middleware->trustProxies(at: '*', headers: $trustedHeaders);
        }

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Tangani 419 Page Expired dengan ramah: alih-alih halaman error, ajax
        // menerima JSON berisi token baru, dan form web dikirim ulang ke
        // halaman sebelumnya bersama data yang tadi diisi.
        //
        // Laravel mengubah TokenMismatchException menjadi HttpException(419)
        // sebelum callback ini dijalankan, sehingga status yang diperiksa.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if (! $request->hasSession()) {
                return response()->view('errors.419', [], 419);
            }

            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi Anda telah berakhir. Silakan kirim ulang.',
                    'csrf_token' => csrf_token(),
                ], 419);
            }

            // Jangan memakai back() mentah-mentah: Referer dapat berisi host
            // lain sehingga berpotensi menjadi open redirect.
            return redirect()
                ->to(SafeRedirect::backUrl($request))
                ->withInput($request->except(['password', 'password_confirmation', '_token', '_method']))
                ->with('error', 'Sesi Anda telah berakhir. Data yang Anda isi sudah dikembalikan, silakan kirim ulang.');
        });
    })->create();
