<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('id');

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('api-login', function (Request $request) {
            $identity = Str::lower((string) ($request->input('username') ?? $request->input('email')));

            return Limit::perMinute(10)->by($identity.'|'.$request->ip());
        });

        Blade::directive('rupiah', function (string $expression) {
            return "<?php \$__rupiah = (float) ({$expression}); echo (\$__rupiah < 0 ? '-Rp ' : 'Rp ') . number_format(abs(\$__rupiah), 0, ',', '.'); ?>";
        });
    }
}
