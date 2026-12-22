<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('public-writes', static function (Request $request): Limit {
            return Limit::perMinute(30)->by((string) $request->ip());
        });

        RateLimiter::for('api', static function (Request $request): Limit {
            $token = $request->bearerToken() ?? $request->header('X-Player-Token');
            $key = is_string($token) && preg_match('/^[a-f0-9]{32}$/', $token)
                ? $token.'|'.$request->ip()
                : (string) $request->ip();

            return Limit::perMinute(1200)->by($key);
        });

        RateLimiter::for('draw', static function (Request $request): Limit {
            $token = $request->bearerToken() ?? $request->header('X-Player-Token');
            $key = is_string($token) && preg_match('/^[a-f0-9]{32}$/', $token)
                ? 'draw|'.$token.'|'.$request->ip()
                : 'draw|'.$request->ip();

            return Limit::perMinute(6000)->by($key);
        });
    }
}
