<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'error' => 'Token de autenticación requerido.',
                'code' => 'SESSION_INVALIDATED',
            ], 401);
        }

        $user = null;

        // 1. Primary: Laravel Sanctum hashed personal access token (multi-device + expiration)
        $accessToken = PersonalAccessToken::findToken($token);
        if ($accessToken) {
            if ($accessToken->expires_at && $accessToken->expires_at->isPast()) {
                $accessToken->delete();

                return response()->json([
                    'error' => 'Tu sesión ha expirado. Inicia sesión nuevamente.',
                    'code' => 'SESSION_EXPIRED',
                ], 401);
            }

            $tokenable = $accessToken->tokenable;
            if ($tokenable instanceof User) {
                $user = $tokenable->withAccessToken($accessToken);
                $accessToken->forceFill(['last_used_at' => now()])->saveQuietly();
            }
        }

        // 2. Fallback: legacy static token (if still active in existing mobile sessions)
        if (! $user) {
            $user = User::where('api_token', $token)->first();
        }

        if (! $user) {
            return response()->json([
                'error' => 'Sesión inválida o expirada.',
                'code' => 'SESSION_INVALIDATED',
            ], 401);
        }

        if ($user->is_active === false) {
            return response()->json([
                'error' => 'Tu cuenta está suspendida. Contacta al administrador escolar.',
                'code' => 'ACCOUNT_SUSPENDED',
            ], 403);
        }

        $request->setUserResolver(fn () => $user);
        $request->attributes->set('institution_id', $user->institution_id ?: 'demo-school');

        return $next($request);
    }
}
