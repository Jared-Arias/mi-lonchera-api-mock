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

    public function recessSlots(): HasMany
    {
        return $this->hasMany(RecessSlot::class, 'institution_id');
    }
}
