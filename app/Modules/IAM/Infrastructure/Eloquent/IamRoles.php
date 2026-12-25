<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IamRoles extends Model
{
    use InteractsWithIntegerKey;
    use SoftDeletes;

    protected $table = 'iam_roles';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_assignable' => 'boolean',
            'is_lock' => 'boolean',
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeSystem(Builder $query): Builder
    {
        return $query->where('is_system', true);
    }

    public function scopeAssignable(Builder $query): Builder
    {
        return $query->where('is_assignable', true);
    }

    public function isSystemRecord(): bool
    {
        return (bool) ($this->is_system ?? false);
    }

    public function isAssignable(): bool
    {
        return (bool) ($this->is_assignable ?? true);
    }

    public function isLocked(): bool
    {
        return (bool) ($this->is_lock ?? false);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->deleted_at === null;
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            IamPermissions::class,
            'iam_role_permissions',
            'id_iam_roles',
            'id_iam_permissions'
        )->withTimestamps();
    }

    public function routePermissions(): BelongsToMany
    {
        return $this->belongsToMany(
            IamRoutesPermissions::class,
            'iam_role_route_permissions',
            'id_iam_roles',
            'id_iam_routes_permissions'
        )->withTimestamps();
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            IamUsers::class,
            'iam_user_roles',
            'id_iam_roles',
            'id_iam_users'
        )->withTimestamps();
    }

    public function accessScopeTypes(): BelongsToMany
    {
        return $this->belongsToMany(
            IamAccessScopeTypes::class,
            'iam_role_access_scope_rules',
            'id_iam_roles',
            'id_iam_access_scope_types'
        )->withTimestamps();
    }

    public function roleAccessScopeRules(): HasMany
    {
        return $this->hasMany(IamRoleAccessScopeRules::class, 'id_iam_roles');
    }
}
