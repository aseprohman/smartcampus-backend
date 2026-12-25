<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IamAccessScopeTypes extends Model
{
    use InteractsWithIntegerKey;
    use SoftDeletes;

    protected $table = 'iam_access_scope_types';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'sort_order' => 'integer',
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

    public function isSystemRecord(): bool
    {
        return (bool) ($this->is_system ?? false);
    }

    public function isAssignable(): bool
    {
        return true;
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->deleted_at === null;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            IamRoles::class,
            'iam_role_access_scope_rules',
            'id_iam_access_scope_types',
            'id_iam_roles'
        )->withTimestamps();
    }

    public function userAccessScopes(): HasMany
    {
        return $this->hasMany(IamUserAccessScopes::class, 'id_iam_access_scope_types');
    }

    public function roleAccessScopeRules(): HasMany
    {
        return $this->hasMany(IamRoleAccessScopeRules::class, 'id_iam_access_scope_types');
    }
}
