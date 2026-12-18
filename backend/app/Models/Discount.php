<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'value',
        'min_order_amount',
        'max_uses',
        'used_count',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function calculateForSubtotal(float $subtotal): float
    {
        if (! $this->is_active || $subtotal < (float) $this->min_order_amount) {
            return 0.0;
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return 0.0;
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 0.0;
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return 0.0;
        }

        return $this->type === 'percent'
            ? round($subtotal * ((float) $this->value / 100), 2)
            : min($subtotal, (float) $this->value);
    }
}
