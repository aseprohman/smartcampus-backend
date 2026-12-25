<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwKurikulumObeSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'kurikulum' => 'kurikulum',
        'id_prodi' => 'id_prodi',
        'prodi' => 'prodi',
        'profil_lulusan' => 'profil_lulusan',
        'cpl' => 'cpl',
        'cpmk' => 'cpmk',
        'subcpmk' => 'subcpmk',
        'mk' => 'mk',
        'total_sks' => 'total_sks',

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
