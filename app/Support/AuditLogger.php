<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\OrderStatusEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AuditLogger
{
    public static function log(
        string $institutionId,
        ?int $actorId,
        string $action,
        string $entityType,
        string|int|null $entityId = null,
        ?array $beforeState = null,
        ?array $afterState = null,
        ?Request $request = null,
    ): void {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        AuditLog::create([
            'institution_id' => $institutionId ?: 'demo-school',
            'actor_id' => $actorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId !== null ? (string) $entityId : null,
            'before_state' => $beforeState,
            'after_state' => $afterState,
            'request_id' => $request?->attributes->get('request_id'),
            'ip_address' => $request?->ip(),
            'created_at' => now(),
        ]);
    }

    public static function orderEvent(
        int $orderId,
        ?string $fromStatus,
        string $toStatus,
        ?int $actorId = null,
        ?string $note = null,
        ?Request $request = null,
    ): void {
        if (! Schema::hasTable('order_status_events')) {
            return;
        }

        OrderStatusEvent::create([
            'order_id' => $orderId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_id' => $actorId,
            'note' => $note,
            'request_id' => $request?->attributes->get('request_id'),
            'created_at' => now(),
        ]);
    }
}
