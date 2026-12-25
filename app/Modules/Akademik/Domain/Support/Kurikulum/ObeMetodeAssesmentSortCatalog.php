<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeMetodeAssesmentSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'metode' => 'metode',
        'deskripsi' => 'deskripsi',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
        'is_lock' => 'is_lock',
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