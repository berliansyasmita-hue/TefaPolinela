<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Role extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'parent_role_id',
        'description',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_role_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_role_id');
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user')
            ->withPivot(['expires_at', 'granted_by'])
            ->withTimestamps();
    }

    /**
     * Collect permissions including inherited permissions from parent roles (F17).
     *
     * @return Collection<int, string>
     */
    public function inheritedPermissionSlugs(array $visited = []): Collection
    {
        if (in_array($this->id, $visited, true)) {
            return collect();
        }

        $visited[] = $this->id;
        $slugs = $this->permissions()->pluck('slug');

        if ($this->parent) {
            $slugs = $slugs->merge($this->parent->inheritedPermissionSlugs($visited));
        }

        return $slugs->unique()->values();
    }
}
