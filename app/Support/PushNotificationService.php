<?php

namespace App\Support;

use App\Models\DevicePushToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PushNotificationService
{
    /**
     * Send push notifications to all registered devices of a user (Expo Push or OneSignal).
     */
    public static function sendToUser(
        int $userId,
        string $title,
        string $body,
        array $data = [],
    ): void {
        if (! Schema::hasTable('device_push_tokens')) {
            return;
        }

        $tokens = DevicePushToken::where('user_id', $userId)->get();
        if ($tokens->isEmpty()) {
            return;
        }

        $expoTokens = $tokens
            ->where('provider', 'expo')
            ->pluck('token')
            ->filter(fn ($t) => str_starts_with((string) $t, 'ExponentPushToken[') || str_starts_with((string) $t, 'ExpoPushToken['))
            ->values()
            ->all();

        if (! empty($expoTokens)) {
            self::dispatchExpo($expoTokens, $title, $body, $data);
        }

        $oneSignalIds = $tokens
            ->where('provider', 'onesignal')
            ->pluck('token')
            ->values()
            ->all();

        if (! empty($oneSignalIds)) {
            self::dispatchOneSignal($oneSignalIds, $title, $body, $data);
        }
    }

    private static function dispatchExpo(array $tokens, string $title, string $body, array $data): void
    {
        $messages = array_map(fn (string $to) => [
            'to' => $to,
            'sound' => 'default',
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ], $tokens);

        try {
            $response = Http::timeout(4)
                ->acceptJson()
                ->post('https://exp.host/--/api/v2/push/send', $messages);

            if ($response->failed()) {
                Log::warning('Expo Push dispatch failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Expo Push exception: '.$e->getMessage());
        }
    }

    private static function dispatchOneSignal(array $subscriptionIds, string $title, string $body, array $data): void
    {
        $appId = (string) config('services.onesignal.app_id', env('ONESIGNAL_APP_ID', ''));
        $apiKey = (string) config('services.onesignal.rest_api_key', env('ONESIGNAL_REST_API_KEY', ''));

        if ($appId === '' || $apiKey === '') {
            return;
        }

        try {
            $response = Http::timeout(4)
                ->withHeaders([
                    'Authorization' => 'Key '.$apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post('https://api.onesignal.com/notifications', [
                    'app_id' => $appId,
                    'include_subscription_ids' => $subscriptionIds,
                    'headings' => ['es' => $title, 'en' => $title],
                    'contents' => ['es' => $body, 'en' => $body],
                    'data' => $data,
                ]);

            if ($response->failed()) {
                Log::warning('OneSignal dispatch failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('OneSignal exception: '.$e->getMessage());
        }
    }
}
