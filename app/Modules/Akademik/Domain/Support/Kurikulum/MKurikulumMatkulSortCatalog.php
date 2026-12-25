<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class MKurikulumMatkulSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_kurikulum' => 'id_kurikulum',
        'id_matkul' => 'id_matkul',
        'semester' => 'semester',
        'is_upload' => 'is_upload',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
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