<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DevicePushToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'token' => ['required', 'string', 'min:10', 'max:255'],
            'provider' => ['nullable', 'in:expo,onesignal'],
            'platform' => ['nullable', 'in:ios,android,web'],
        ]);

        DevicePushToken::updateOrCreate(
            ['token' => trim($validated['token'])],
            [
                'user_id' => $user->id,
                'provider' => $validated['provider'] ?? 'expo',
                'platform' => $validated['platform'] ?? 'android',
                'last_used_at' => now(),
            ]
        );

        return response()->json(['ok' => true], 201);
    }

    public function destroy(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        DevicePushToken::where('user_id', $user->id)
            ->where('token', trim($validated['token']))
            ->delete();

        return response()->json(['ok' => true]);
    }
}
