<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class TenantScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * NOTE: This scope is ONLY active when a user session is present (HTTP context).
     * In CLI/Queue contexts, Auth::check() returns false and this scope is a no-op by design.
     * Use Product::withoutGlobalScopes() for explicit bypass in public API contexts.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user && $user->role === UserRole::TenantAdmin && $user->tenant_id !== null) {
                $builder->where($model->getTable().'.tenant_id', $user->tenant_id);
            }
        }
    }
}
