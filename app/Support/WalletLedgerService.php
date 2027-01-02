<?php

namespace App\Support;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WalletLedgerService
{
    /**
     * Append a positive entry (+amount) to the immutable ledger and sync the cached balance.
     */
    public static function credit(
        User $student,
        float $amountUsd,
        string $type = 'topup',
        ?int $actorId = null,
        ?int $guardianId = null,
        ?int $orderId = null,
        ?string $note = null,
        ?Request $request = null,
        ?string $idempotencyKey = null,
    ): WalletTransaction {
        $positive = round(abs($amountUsd), 2);
        if ($positive <= 0) {
            throw new RuntimeException('El monto del abono debe ser mayor a cero.');
        }

        return self::appendEntry(
            student: $student,
            signedDeltaUsd: $positive,
            type: $type,
            actorId: $actorId,
            guardianId: $guardianId,
            orderId: $orderId,
            note: $note,
            request: $request,
            idempotencyKey: $idempotencyKey,
            requireSufficientBalance: false,
        );
    }

    /**
     * Append a negative entry (-amount) to the immutable ledger with row locking & sufficiency check.
     */
    public static function debit(
        User $student,
        float $amountUsd,
        string $type = 'purchase',
        ?int $actorId = null,
        ?int $guardianId = null,
        ?int $orderId = null,
        ?string $note = null,
        ?Request $request = null,
        ?string $idempotencyKey = null,
    ): WalletTransaction {
        $positive = round(abs($amountUsd), 2);
        if ($positive <= 0) {
            throw new RuntimeException('El monto del débito debe ser mayor a cero.');
        }

        return self::appendEntry(
            student: $student,
            signedDeltaUsd: -$positive,
            type: $type,
            actorId: $actorId,
            guardianId: $guardianId,
            orderId: $orderId,
            note: $note,
            request: $request,
            idempotencyKey: $idempotencyKey,
            requireSufficientBalance: true,
        );
    }

    /**
     * Compute authoritative balance directly from the append-only ledger.
     */
    public static function ledgerBalance(int $studentId): float
    {
        return round((float) WalletTransaction::where('student_id', $studentId)->sum('amount'), 2);
    }

    public static function extractIdempotencyKey(?Request $request): ?string
    {
        if (! $request) {
            return null;
        }

        $key = trim((string) $request->header('Idempotency-Key', ''));

        return ($key !== '' && strlen($key) <= 120) ? $key : null;
    }

    private static function appendEntry(
        User $student,
        float $signedDeltaUsd,
        string $type,
        ?int $actorId,
        ?int $guardianId,
        ?int $orderId,
        ?string $note,
        ?Request $request,
        ?string $idempotencyKey,
        bool $requireSufficientBalance,
    ): WalletTransaction {
        $resolvedKey = $idempotencyKey ?? self::extractIdempotencyKey($request);
        $requestId = $request?->attributes->get('request_id');

        return DB::transaction(function () use (
            $student,
            $signedDeltaUsd,
            $type,
            $actorId,
            $guardianId,
            $orderId,
            $note,
            $resolvedKey,
            $requestId,
            $requireSufficientBalance,
        ) {
            // 1. Idempotency check: if this key already executed, return existing entry without double-charging
            if ($resolvedKey !== null) {
                $existing = WalletTransaction::where('idempotency_key', $resolvedKey)->first();
                if ($existing) {
                    $student->refresh();

                    return $existing;
                }
            }

            // 2. Lock student row to prevent concurrent race conditions / double-spend
            /** @var User $lockedStudent */
            $lockedStudent = User::where('id', $student->id)->lockForUpdate()->firstOrFail();

            // 3. Authoritative balance from append-only ledger
            $balanceBefore = self::ledgerBalance($lockedStudent->id);

            if ($requireSufficientBalance && ($balanceBefore + $signedDeltaUsd) < -0.0001) {
                throw new RuntimeException('INSUFFICIENT_BALANCE');
            }

            $balanceAfter = round($balanceBefore + $signedDeltaUsd, 2);

            // 4. Append immutable ledger row (never update or delete past entries)
            $entry = WalletTransaction::create([
                'institution_id' => $lockedStudent->institution_id ?: 'demo-school',
                'student_id' => $lockedStudent->id,
                'student_name' => $lockedStudent->name,
                'guardian_id' => $guardianId ?? $lockedStudent->guardian_id,
                'actor_id' => $actorId,
                'order_id' => $orderId,
                'type' => $type,
                'balance_before' => $balanceBefore,
                'amount' => $signedDeltaUsd,
                'balance_after' => $balanceAfter,
                'currency_code' => 'USD',
                'note' => $note,
                'request_id' => $requestId,
                'idempotency_key' => $resolvedKey,
            ]);

            // 5. Sync cached balance columns atomically
            $lockedStudent->available_balance = $balanceAfter;
            $lockedStudent->save();
            $lockedStudent->syncNormalizedStudentData($guardianId ?? $actorId);

            // Keep caller's model instance fresh
            $student->available_balance = $balanceAfter;

            return $entry;
        });
    }
}
