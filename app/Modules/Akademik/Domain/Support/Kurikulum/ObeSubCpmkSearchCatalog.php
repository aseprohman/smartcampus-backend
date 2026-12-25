<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeSubCpmkSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_obe_cpmk_cpl' => [
            'target' => 'id_obe_cpmk_cpl',
            'mode' => 'exact',
        ],
        'kode' => [
            'target' => 'kode',
            'mode' => 'text',
        ],
        'deskripsi' => [
            'target' => 'deskripsi',
            'mode' => 'text',
        ],
        'id_kurikulum_matkul' => [
            'target' => 'obeCpmkCpl.obeCpmk.id_kurikulum_matkul',
            'mode' => 'exact',
        ],
        'indikator' => [
            'target' => 'indikator',
            'mode' => 'text',
        ],
        'bobot_cpmk' => [
            'target' => 'bobot_cpmk',
            'mode' => 'exact',
        ],
        'is_active' => [
            'target' => 'is_active',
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
