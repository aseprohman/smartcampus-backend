<?php

namespace App\Modules\IAM\Domain\Support;

final class RolePermissionSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_iam_roles' => 'id_iam_roles',
        'id_iam_permissions' => 'id_iam_permissions',
        'role_code' => 'role_code',
        'role_name' => 'role_name',
        'permission_name' => 'permission_name',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
    ];

    /**
     * @return array<string, string>
     */
    public static function sortableMap(): array
    {
        return self::SORTABLE_MAP;
    }

    /**
     * @return list<string>
     */
    public static function sortableKeys(): array
    {
        return array_keys(self::SORTABLE_MAP);
    }
}
