<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'image_url',
        'is_approved',
        'requested_by_tenant_id',
        'request_notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_approved' => 'boolean',
    ];

    /**
     * Scope a query to only include approved categories.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('is_approved', true);
    }

    /**
     * Get the tenant that requested this category.
     *
     * @return BelongsTo<Tenant, Category>
     */
    public function requestedByTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'requested_by_tenant_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Retrieve hierarchical category tree using a recursive CTE query (F94).
     *
     * @return array<int, object>
     */
    public static function recursiveTree(): array
    {
        return DB::select('
            WITH RECURSIVE category_tree AS (
                SELECT id, parent_id, name, slug, is_approved, 0 AS depth, CAST(name AS TEXT) AS path
                FROM categories
                WHERE parent_id IS NULL AND deleted_at IS NULL
                UNION ALL
                SELECT c.id, c.parent_id, c.name, c.slug, c.is_approved, ct.depth + 1, ct.path || \' > \' || c.name
                FROM categories c
                INNER JOIN category_tree ct ON c.parent_id = ct.id
                WHERE c.deleted_at IS NULL
            )
            SELECT * FROM category_tree ORDER BY path ASC
        ');
    }

    /**
     * Get all products belonging to this category.
     *
     * @return HasMany<Product>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
