<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institution extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'ruc',
        'address',
        'currency_code',
        'plan_type',
        'monthly_fee',
        'is_active',
        'announcement_title',
        'announcement_body',
        'announcement_active',
    ];

    protected function casts(): array
    {
        return [
            'monthly_fee' => 'float',
            'is_active' => 'boolean',
            'announcement_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'institution_id');
    }

    public function bars(): HasMany
    {
        return $this->hasMany(Bar::class, 'institution_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'institution_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'institution_id');
    }

    public function recessSlots(): HasMany
    {
        return $this->hasMany(RecessSlot::class, 'institution_id');
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class, 'institution_id');
    }

    public function consentLogs(): HasMany
    {
        return $this->hasMany(ConsentLog::class, 'institution_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'institution_id');
    }
}
