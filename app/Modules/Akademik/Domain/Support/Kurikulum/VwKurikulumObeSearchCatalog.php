<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwKurikulumObeSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id' => [
            'target' => 'id',
            'mode' => 'exact',
        ],
        'kurikulum' => [
            'target' => 'kurikulum',
            'mode' => 'text',
        ],
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'prodi' => [
            'target' => 'prodi',
            'mode' => 'text',
        ],
        'profil_lulusan' => [
            'target' => 'profil_lulusan',
            'mode' => 'exact',
        ],
        'cpl' => [
            'target' => 'cpl',
            'mode' => 'exact',
        ],
        'cpmk' => [
            'target' => 'cpmk',
            'mode' => 'exact',
        ],
        'subcpmk' => [
            'target' => 'subcpmk',
            'mode' => 'exact',
        ],
        'mk' => [
            'target' => 'mk',
            'mode' => 'exact',
        ],
        'total_sks' => [
            'target' => 'total_sks',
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
