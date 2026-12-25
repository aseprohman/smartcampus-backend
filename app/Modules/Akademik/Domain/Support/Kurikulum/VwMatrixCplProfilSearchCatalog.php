<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwMatrixCplProfilSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_kurikulum' => [
            'target' => 'id_kurikulum',
            'mode' => 'exact',
        ],
        'id_obe_cpl' => [
            'target' => 'id_obe_cpl',
            'mode' => 'exact',
        ],
        'kode_cpl' => [
            'target' => 'kode_cpl',
            'mode' => 'text',
        ],
        'deskripsi_cpl' => [
            'target' => 'deskripsi_cpl',
            'mode' => 'text',
        ],
        'profil_lulusan' => [
            'target' => 'profil_lulusan',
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