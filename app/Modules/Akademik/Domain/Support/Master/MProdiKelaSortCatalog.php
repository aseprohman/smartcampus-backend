<?php

namespace App\Modules\Akademik\Domain\Support\Master;

final class MProdiKelaSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'kelas' => 'kelas',
        'keterangan' => 'keterangan',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
        'is_active' => 'is_active',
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