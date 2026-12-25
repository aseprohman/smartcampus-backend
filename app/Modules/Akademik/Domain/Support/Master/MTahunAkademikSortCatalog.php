<?php

namespace App\Modules\Akademik\Domain\Support\Master;

final class MTahunAkademikSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'tahun_1' => 'tahun_1',
        'tahun_2' => 'tahun_2',
        'jenis' => 'jenis',
        'is_active' => 'is_active',
        'id_feeder' => 'id_feeder',
        'start_date' => 'start_date',
        'end_date' => 'end_date',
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