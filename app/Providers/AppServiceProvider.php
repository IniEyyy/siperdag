<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        // Produksi di balik proxy/TLS: paksa URL & redirect memakai HTTPS.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // API publik bersifat read-only: batasi 60 permintaan/menit per IP agar tidak di-scrape.
        RateLimiter::for('api-public', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
    }
}
