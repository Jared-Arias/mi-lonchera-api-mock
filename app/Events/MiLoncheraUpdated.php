<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MiLoncheraUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $domain,
        public string $action,
        public array $payload = [],
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('mi-lonchera')];
    }

    public function broadcastAs(): string
    {
        return 'lonchera.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'domain' => $this->domain,
            'action' => $this->action,
            'payload' => $this->payload,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
