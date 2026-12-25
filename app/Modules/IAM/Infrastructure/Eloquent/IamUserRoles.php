<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IamUserRoles extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_user_roles';

    public function getUserIdAttribute(): mixed
    {
        return $this->getAttribute('id_iam_users');
    }

    public function setUserIdAttribute(mixed $value): void
    {
        $this->setAttribute('id_iam_users', $value);
    }

    public function getRoleIdAttribute(): mixed
    {
        return $this->getAttribute('id_iam_roles');
    }

    public function setRoleIdAttribute(mixed $value): void
    {
        $this->setAttribute('id_iam_roles', $value);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(IamUsers::class, 'id_iam_users')->withTrashed();
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(IamRoles::class, 'id_iam_roles');
    }

    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('id_iam_users', (int) $userId);
    }

    public function scopeForRole(Builder $query, string $roleId): Builder
    {
        return $query->where('id_iam_roles', (int) $roleId);
    }
}
