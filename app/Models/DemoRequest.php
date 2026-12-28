<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemoRequest extends Model
{
    protected $fillable = [
        'school_name',
        'contact_name',
        'contact_role',
        'contact_info',
        'students_count',
        'status',
        'notes',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'students_count' => 'integer',
        ];
    }
}
