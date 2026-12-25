<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_iam_roles', 'id_iam_permissions'])]
final class IamRolePermissions extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_role_permissions';

    protected $appends = [
        'role_code',
        'role_name',
        'permission_code',
        'permission_name',
        'label',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function getRoleIdAttribute(): mixed
    {
        return $this->getAttribute('id_iam_roles');
    }

    public function setRoleIdAttribute(mixed $value): void
    {
        $this->setAttribute('id_iam_roles', $value);
    }

    public function getPermissionIdAttribute(): mixed
    {
        return $this->getAttribute('id_iam_permissions');
    }

    public function setPermissionIdAttribute(mixed $value): void
    {
        $this->setAttribute('id_iam_permissions', $value);
    }

    public function getRoleCodeAttribute(): ?string
    {
        return $this->role?->code;
    }

    public function getRoleNameAttribute(): ?string
    {
        return $this->role?->name;
    }

    public function getPermissionCodeAttribute(): ?string
    {
        return $this->permission?->code;
    }

    public function getPermissionNameAttribute(): ?string
    {
        return $this->permission?->name;
    }

    public function getLabelAttribute(): ?string
    {
        return $this->permission_code;
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(IamRoles::class, 'id_iam_roles');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(IamPermissions::class, 'id_iam_permissions');
    }
}
