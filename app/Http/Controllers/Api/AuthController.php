<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Currency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:140'],
            'password' => ['required', 'string', 'max:120'],
            'deviceName' => ['nullable', 'string', 'max:80'],
        ]);

        $identifier = strtolower(trim($validated['identifier']));
        $alias = explode('@', $identifier)[0];

        $aliasMap = [
            'student' => 'estudiante',
            'guardian' => 'tutor',
            'cashier' => 'cajero',
            'pos' => 'cajero',
            'operator' => 'operador',
            'bar' => 'admin',
            'bar_admin' => 'admin',
            'admin-bar' => 'admin',
            'admin_bar' => 'admin',
            'school' => 'colegio',
            'school_admin' => 'colegio',
            'admin-school' => 'colegio',
            'admin_school' => 'colegio',
        ];
        $resolvedAlias = $aliasMap[$alias] ?? $alias;

        $user = User::whereRaw('LOWER(email) = ?', [$identifier])
            ->orWhereRaw('LOWER(username) = ?', [$resolvedAlias])
            ->first();

        if (! $user) {
            return response()->json([
                'error' => 'Credenciales inválidas. Verifica tu usuario y contraseña.',
            ], 401);
        }

        if ($user->is_active === false) {
            return response()->json([
                'error' => 'Tu cuenta está suspendida. Contacta al administrador escolar.',
                'code' => 'ACCOUNT_SUSPENDED',
            ], 403);
        }

        $allowAnyPassword = filter_var(env('MOCK_ALLOW_ANY_PASSWORD', false), FILTER_VALIDATE_BOOLEAN);
        $passwordValid = Hash::check($validated['password'], $user->password) || $allowAnyPassword;

        if (! $passwordValid) {
            return response()->json([
                'error' => 'Contraseña incorrecta.',
            ], 401);
        }

        // Issue a real Sanctum hashed personal access token with 30-day expiration
        $deviceName = trim((string) ($validated['deviceName'] ?? $request->userAgent() ?? 'mobile-app'));
        $tokenTtlDays = max(1, (int) env('SANCTUM_TOKEN_TTL_DAYS', 30));
        $newToken = $user->createToken(
            mb_substr($deviceName, 0, 80),
            ['role:'.$user->role],
            now()->addDays($tokenTtlDays)
        );

        $currency = Currency::active($request);

        return response()->json([
            'token' => $newToken->plainTextToken,
            'expiresAt' => $newToken->accessToken->expires_at?->toIso8601String(),
            'currency' => Currency::meta($currency),
            'user' => $this->serializeUser($user, $currency),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $currency = Currency::active($request);

        return response()->json([
            'currency' => Currency::meta($currency),
            'user' => $this->serializeUser($user, $currency),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $currentToken = $user?->currentAccessToken();

        if ($currentToken && method_exists($currentToken, 'delete')) {
            $currentToken->delete();
        }

        return response()->json([
            'ok' => true,
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    private function serializeUser(User $user, array $currency): array
    {
        $institutionName = $user->institution?->name ?? $user->institution_name;

        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'institutionId' => $user->institution_id,
            'institutionName' => $institutionName,
            'barId' => $user->bar_id,
            'course' => $user->course,
            'parallel' => $user->parallel,
            'shift' => $user->shift,
            'purchaseStatus' => $user->purchase_status,
            'dailyLimit' => Currency::convertFromBase((float) $user->daily_limit, $currency),
            'availableBalance' => Currency::convertFromBase((float) $user->available_balance, $currency),
            'restrictions' => $user->restrictions ?? [],
        ];
    }
}
