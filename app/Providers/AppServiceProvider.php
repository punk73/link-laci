<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // New guest accounts: generous for shared mobile IPs, tight enough to stop scripts.
        RateLimiter::for('guest', fn (Request $r) => Limit::perHour(30)->by($r->ip()));
        RateLimiter::for('restore', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
    }
}
