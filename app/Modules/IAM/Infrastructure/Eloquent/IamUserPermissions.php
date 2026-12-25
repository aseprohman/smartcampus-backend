<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IamUserPermissions extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_user_permissions';

    public function getUserIdAttribute(): mixed
    {
        return $this->getAttribute('id_iam_users');
    }

    public function setUserIdAttribute(mixed $value): void
    {
        $this->setAttribute('id_iam_users', $value);
    }

    public function getPermissionIdAttribute(): mixed
    {
        return $this->getAttribute('id_iam_permissions');
    }

    public function setPermissionIdAttribute(mixed $value): void
    {
        $this->setAttribute('id_iam_permissions', $value);
    }

    protected function casts(): array
    {
        return [
            'is_allowed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(IamUsers::class, 'id_iam_users')->withTrashed();
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(IamPermissions::class, 'id_iam_permissions');
    }

    public function scopeForUser(Builder $query, string $userId): Builder
    {
        return $query->where('id_iam_users', (int) $userId);
    }

    public function scopeForPermission(Builder $query, string $permissionId): Builder
    {
        return $query->where('id_iam_permissions', (int) $permissionId);
    }

    public function scopeAllowed(Builder $query): Builder
    {
        return $query->where('is_allowed', true);
    }

    public function scopeDenied(Builder $query): Builder
    {
        return $query->where('is_allowed', false);
    }
}
