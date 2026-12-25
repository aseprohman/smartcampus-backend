<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeRpsPertemuanCpmkSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_obe_rps_pertemuan' => [
            'target' => 'id_obe_rps_pertemuan',
            'mode' => 'exact',
        ],
        'id_obe_cpmk_cpl' => [
            'target' => 'id_obe_cpmk_cpl',
            'mode' => 'exact',
        ],
        'id_obe_sub_cpmk' => [
            'target' => 'id_obe_sub_cpmk',
            'mode' => 'exact',
        ],
    ];

    /**
     * @return array<string, array{target:string, mode:string}>
     */
    public static function searchableMap(): array
    {
        return self::SEARCHABLE_MAP;
    }

    /**
     * @return list<string>
     */
    public static function searchableKeys(): array
    {
        return array_keys(self::SEARCHABLE_MAP);
    }
}