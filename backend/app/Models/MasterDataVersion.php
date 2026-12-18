<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterDataVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'entity_type',
        'entity_id',
        'version',
        'data',
        'changed_by',
        'reason',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public static function record(Model $model, ?int $userId = null, ?string $reason = null): self
    {
        $latestVersion = (int) static::where('entity_type', $model::class)
            ->where('entity_id', $model->getKey())
            ->max('version');

        return static::create([
            'entity_type' => $model::class,
            'entity_id' => $model->getKey(),
            'version' => $latestVersion + 1,
            'data' => $model->toArray(),
            'changed_by' => $userId,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }
}
