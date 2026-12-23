<?php

namespace App\Support;

use App\Events\MiLoncheraUpdated;
use Illuminate\Support\Facades\Log;

class RealtimeBroadcaster
{
    public static function emit(string $domain, string $action, array $payload = []): void
    {
        try {
            event(new MiLoncheraUpdated($domain, $action, $payload));
        } catch (\Throwable $e) {
            Log::warning('[Reverb] Broadcast skipped: '.$e->getMessage());
        }
    }
}
