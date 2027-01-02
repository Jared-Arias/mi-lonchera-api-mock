<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'institution_id',
        'code',
        'bar_id',
        'bar_name',
        'student_id',
        'cashier_id',
        'delivered_by',
        'delivered_at',
        'student_name',
        'status',
        'total_amount',
        'currency_code',
        'total_quantity',
        'payment_method',
        'pickup_slot',
        'pickup_label',
        'qr_token',
        'channel',
        'request_id',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'float',
            'total_quantity' => 'integer',
            'delivered_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
