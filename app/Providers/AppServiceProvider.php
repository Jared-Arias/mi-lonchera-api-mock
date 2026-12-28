<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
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
        app()->setLocale('es');
        Carbon::setLocale('es');

        if (! app()->runningInConsole()) {
            $host = strtolower((string) request()->getHost());
            $isLocal = in_array($host, ['localhost', '127.0.0.1'], true) || str_ends_with($host, '.test');
            if (! $isLocal || request()->header('X-Forwarded-Proto') === 'https') {
                URL::forceScheme('https');
            }
        }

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
