<?php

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

        // Deteksi HTTPS (dan flag "secure" pada cookie sesi) harus tetap benar
        // ketika aplikasi berada di balik proxy/CDN seperti Cloudflare.
        $trustedProxies = env('TRUSTED_PROXIES');

        if (is_string($trustedProxies) && $trustedProxies !== '') {
            $middleware->trustProxies(
                at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies))
            );
        } elseif (env('APP_ENV') === 'production') {
            $middleware->trustProxies(at: '*');
        }

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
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

            return back()
                ->withInput($request->except(['password', 'password_confirmation', '_token', '_method']))
                ->with('error', 'Sesi Anda telah berakhir. Data yang Anda isi sudah dikembalikan, silakan kirim ulang.');
        });
    })->create();
