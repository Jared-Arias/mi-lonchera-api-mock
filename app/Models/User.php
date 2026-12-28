<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'institution_id',
        'institution_name',
        'bar_id',
        'course',
        'parallel',
        'shift',
        'purchase_status',
        'is_active',
        'daily_limit',
        'available_balance',
        'restrictions',
        'allowed_slots',
        'low_balance_threshold',
        'notify_on_purchase',
        'guardian_id',
        'api_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'restrictions' => 'array',
            'allowed_slots' => 'array',
            'low_balance_threshold' => 'float',
            'notify_on_purchase' => 'boolean',
            'is_active' => 'boolean',
            'daily_limit' => 'float',
            'available_balance' => 'float',
        ];
    }
}
