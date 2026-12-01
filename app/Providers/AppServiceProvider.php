<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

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

        Blade::directive('rupiah', function (string $expression) {
            return "<?php \$__rupiah = (float) ({$expression}); echo (\$__rupiah < 0 ? '-Rp ' : 'Rp ') . number_format(abs(\$__rupiah), 0, ',', '.'); ?>";
        });
    }
}
