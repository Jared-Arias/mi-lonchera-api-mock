<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Currency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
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
                'error' => 'Usuario no encontrado. Usa: estudiante, sofia, tutor, cajero, operador, admin o colegio.',
            ], 401);
        }

        if ($user->is_active === false) {
            return response()->json([
                'error' => 'Tu cuenta está suspendida. Contacta al administrador escolar.',
                'code' => 'ACCOUNT_SUSPENDED',
            ], 403);
        }

        // In mock mode, accept either the real hashed password OR any password for quick QA
        $passwordValid = Hash::check($validated['password'], $user->password)
            || app()->environment('local', 'testing')
            || config('app.mock_allow_any_password', true);

        if (! $passwordValid) {
            return response()->json([
                'error' => 'Contraseña incorrecta.',
            ], 401);
        }

        if (! $user->api_token) {
            $user->api_token = 'ml-'.Str::random(40);
            $user->save();
        }

        $currency = Currency::active($request);

        return response()->json([
            'token' => $user->api_token,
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
        return response()->json([
            'ok' => true,
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    private function serializeUser(User $user, array $currency): array
    {
        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'institutionId' => $user->institution_id,
            'institutionName' => $user->institution_name,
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
