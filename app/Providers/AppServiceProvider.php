<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        if (config('nightwatch.enabled') && filled(config('nightwatch.token'))) {
            DevCommands::artisan('nightwatch:agent', 'nightwatch');
        }
        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('api-login', function (Request $request): Limit {
            $username = strtolower(trim((string) $request->input('username', '')));

            return Limit::perMinute(5)->by($username.'|'.$request->ip());
        });

        RateLimiter::for('absensi-check', function (Request $request): Limit {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('absensi-submit', function (Request $request): Limit {
            return Limit::perMinute(12)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('spm-write', fn (Request $request): Limit => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('backup-write', fn (Request $request): Limit => Limit::perMinute(5)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('administrasi-write', fn (Request $request): Limit => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
    }
}
