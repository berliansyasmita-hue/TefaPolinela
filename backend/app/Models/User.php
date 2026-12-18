<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if ($user->role === UserRole::SuperAdmin && static::where('role', UserRole::SuperAdmin)->exists()) {
                throw new \DomainException('Hanya boleh ada 1 akun Super Admin di sistem.');
            }
        });

        static::updating(function (User $user): void {
            if ($user->isDirty('role') && $user->role === UserRole::SuperAdmin && static::where('role', UserRole::SuperAdmin)->where('id', '!=', $user->id)->exists()) {
                throw new \DomainException('Hanya boleh ada 1 akun Super Admin di sistem.');
            }
        });

        static::deleting(function (User $user): void {
            if ($user->isSuperAdmin()) {
                throw new \DomainException('Akun Super Admin utama tidak dapat dihapus demi keamanan sistem.');
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'username',
        'email',
        'email_verified_at',
        'password',
        'role',
        'is_active',
        'failed_login_attempts',
        'locked_until',
        'two_factor_enabled',
        'privacy_accepted_at',
        'anonymized_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
            'two_factor_enabled' => 'boolean',
            'privacy_accepted_at' => 'datetime',
            'anonymized_at' => 'datetime',
        ];
    }

    /**
     * Get the tenant that this user belongs to.
     *
     * @return BelongsTo<Tenant, User>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Determine if the user is a super admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    /**
     * Determine if the user is a tenant admin.
     */
    public function isTenantAdmin(): bool
    {
        return $this->role === UserRole::TenantAdmin;
    }

    /**
     * Determine if the user is a customer.
     */
    public function isCustomer(): bool
    {
        return $this->role === UserRole::Customer;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')
            ->withPivot(['expires_at', 'granted_by'])
            ->withTimestamps();
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(LoginLog::class);
    }

    public function userSessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    public function externalIdentities(): HasMany
    {
        return $this->hasMany(ExternalIdentity::class);
    }

    public function accountStatusLogs(): HasMany
    {
        return $this->hasMany(AccountStatusLog::class);
    }

    /**
     * Collect all active permission slugs (direct, inherited from parent roles, or legacy enum fallback).
     *
     * @return Collection<int, string>
     */
    public function allPermissions(): Collection
    {
        if ($this->isSuperAdmin()) {
            $all = Permission::pluck('slug');
            if ($all->isNotEmpty()) {
                return $all;
            }
        }

        $activeRoles = $this->roles()
            ->where(function ($query): void {
                $query->whereNull('role_user.expires_at')
                    ->orWhere('role_user.expires_at', '>', now());
            })
            ->get();

        return $activeRoles
            ->flatMap(fn (Role $role) => $role->inheritedPermissionSlugs())
            ->unique()
            ->values();
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->allPermissions()->contains($permissionSlug);
    }

    /**
     * Determine if the user can access the given Filament panel.
     * Super Admin: akses penuh ke semua resource
     * Tenant Admin: akses terbatas (hanya resource milik tenant sendiri)
     */
    public function canAccessPanel(Panel $panel): bool
    {
        $canAccess = ($this->is_active ?? true) && in_array($this->role, [UserRole::SuperAdmin, UserRole::TenantAdmin], true);

        if ($canAccess) {
            \Illuminate\Support\Facades\Log::info('Admin panel accessed', [
                'user_id'    => $this->id,
                'email'      => $this->email,
                'role'       => $this->role->value,
                'ip'         => request()->ip(),
                'user_agent' => request()->userAgent(),
                'panel'      => $panel->getId(),
            ]);
        }

        return $canAccess;
    }
}
