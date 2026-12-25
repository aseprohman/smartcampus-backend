<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeRpsPertemuanCpmkSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_obe_rps_pertemuan' => 'id_obe_rps_pertemuan',
        'id_obe_cpmk_cpl' => 'id_obe_cpmk_cpl',
        'id_obe_sub_cpmk' => 'id_obe_sub_cpmk',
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