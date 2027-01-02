<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class WalletTransaction extends Model
{
    protected $fillable = [
        'institution_id',
        'student_id',
        'student_name',
        'guardian_id',
        'actor_id',
        'order_id',
        'type',
        'balance_before',
        'amount',
        'balance_after',
        'currency_code',
        'note',
        'request_id',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'balance_before' => 'float',
            'amount' => 'float',
            'balance_after' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('El libro contable (wallet_transactions) es inmutable: no se pueden editar asientos pasados. Registra un asiento de reverso o ajuste.');
        });

        static::deleting(function (): void {
            throw new LogicException('El libro contable (wallet_transactions) es inmutable: no se pueden eliminar asientos pasados.');
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
