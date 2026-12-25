<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeCpmkCplSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_obe_cpmk' => [
            'target' => 'id_obe_cpmk',
            'mode' => 'exact',
        ],
        'id_obe_cpl' => [
            'target' => 'id_obe_cpl',
            'mode' => 'exact',
        ],
        'bobot_kontribusi' => [
            'target' => 'bobot_kontribusi',
            'mode' => 'exact',
        ],
        'id_kurikulum' => [
            'target' => 'obeCpl.id_kurikulum',
            'mode' => 'exact',
        ],
        'id_kurikulum_matkul' => [
            'target' => 'obeCpmk.id_kurikulum_matkul',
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