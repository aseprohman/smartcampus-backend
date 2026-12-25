<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class MKurikulumBatasSkSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_kurikulum' => 'id_kurikulum',
        'ipk_start' => 'ipk_start',
        'ipk_end' => 'ipk_end',
        'jml_sks' => 'jml_sks',
        'keterangan' => 'keterangan',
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