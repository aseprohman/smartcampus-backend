<?php

namespace App\Modules\IAM\Domain\Support;

final class RoutesPermissionSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_iam_routes' => 'id_iam_routes',
        'id_iam_permissions' => 'id_iam_permissions',
        'method' => 'method',
        'uri_pattern' => 'uri_pattern',
        'permission_code' => 'permission_code',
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
