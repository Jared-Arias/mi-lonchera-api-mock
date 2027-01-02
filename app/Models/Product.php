<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'institution_id',
        'bar_id',
        'category_id',
        'category',
        'name',
        'subtitle',
        'price',
        'currency_code',
        'image_url',
        'is_suggested',
        'is_featured_combo',
        'is_available',
        'tags',
        'preparation_minutes',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'is_suggested' => 'boolean',
            'is_featured_combo' => 'boolean',
            'is_available' => 'boolean',
            'tags' => 'array',
            'preparation_minutes' => 'integer',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id');
    }

    public function bar(): BelongsTo
    {
        return $this->belongsTo(Bar::class, 'bar_id');
    }
}
