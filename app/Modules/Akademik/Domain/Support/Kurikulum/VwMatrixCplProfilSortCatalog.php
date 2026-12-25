<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwMatrixCplProfilSortCatalog
{
    private const SORTABLE_MAP = [
        'id_kurikulum' => 'id_kurikulum',
        'id_obe_cpl' => 'id_obe_cpl',
        'kode_cpl' => 'kode_cpl',
        'deskripsi_cpl' => 'deskripsi_cpl',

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