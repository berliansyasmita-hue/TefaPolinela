<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityAlert extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'alert_type',
        'severity',
        'description',
        'is_resolved',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'is_resolved' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}
