<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProfile extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'course',
        'parallel',
        'shift',
        'purchase_status',
        'daily_limit',
        'available_balance',
        'low_balance_threshold',
        'notify_on_purchase',
    ];

    protected function casts(): array
    {
        return [
            'daily_limit' => 'float',
            'available_balance' => 'float',
            'low_balance_threshold' => 'float',
            'notify_on_purchase' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
