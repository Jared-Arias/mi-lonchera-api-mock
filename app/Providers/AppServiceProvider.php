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
        RateLimiter::for('login', function (Request $request) {
            $identifier = strtolower(trim((string) $request->input('identifier', '')));

            return Limit::perMinute(10)
                ->by($identifier.'|'.$request->ip())
                ->response(fn () => response()->json([
                    'error' => 'Demasiados intentos de inicio de sesión. Espera un minuto.',
                    'code' => 'RATE_LIMITED',
                ], 429));
        });

        RateLimiter::for('demo-requests', function (Request $request) {
            return Limit::perMinute(5)
                ->by($request->ip())
                ->response(fn () => response()->json([
                    'error' => 'Demasiadas solicitudes enviadas. Intenta nuevamente en un minuto.',
                    'code' => 'RATE_LIMITED',
                ], 429));
        });

        RateLimiter::for('api', function (Request $request) {
            $key = $request->user()?->id
                ? 'user:'.$request->user()->id
                : 'ip:'.$request->ip();

            return Limit::perMinute(120)->by($key);
        });
    }
}
