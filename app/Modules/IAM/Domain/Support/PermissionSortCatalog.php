<?php

namespace App\Modules\IAM\Domain\Support;

final class PermissionSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'name' => 'name',
        'module' => 'module',
        'category' => 'category',
        'status' => 'status',
        'is_system' => 'is_system',
        'is_assignable' => 'is_assignable',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        //'systemModule.module' => 'systemModule.module',
        //'systemFeature.features_folder' => 'systemFeature.features_folder',
        'system_module.module' => 'system_module.module',
        'system_feature.features_folder' => 'systemFeature.features_folder',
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
