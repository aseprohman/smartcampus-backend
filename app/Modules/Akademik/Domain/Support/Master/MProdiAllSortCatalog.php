<?php

namespace App\Modules\Akademik\Domain\Support\Master;

final class MProdiAllSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_perguruan_tinggi' => 'id_perguruan_tinggi',
        'kode' => 'kode',
        'prodi' => 'prodi',
        'status' => 'status',
        'id_jenjang_pendidikan' => 'id_jenjang_pendidikan',
        'id_feeder' => 'id_feeder',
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