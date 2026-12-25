<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwSummaryProfilLulusanSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_obe_profil_lulusan' => [
            'target' => 'id_obe_profil_lulusan',
            'mode' => 'exact',
        ],
        'id_kurikulum' => [
            'target' => 'id_kurikulum',
            'mode' => 'exact',
        ],
        'kode_profil_lulusan' => [
            'target' => 'kode_profil_lulusan',
            'mode' => 'text',
        ],
        'profil_lulusan' => [
            'target' => 'profil_lulusan',
            'mode' => 'text',
        ],
        'deskripsi' => [
            'target' => 'deskripsi',
            'mode' => 'text',
        ],
        'is_active' => [
            'target' => 'is_active',
            'mode' => 'exact',
        ],
        'jumlah_cpl' => [
            'target' => 'jumlah_cpl',
            'mode' => 'exact',
        ],
        'jumlah_mata_kuliah' => [
            'target' => 'jumlah_mata_kuliah',
            'mode' => 'exact',
        ],
        'jumlah_sks' => [
            'target' => 'jumlah_sks',
            'mode' => 'exact',
        ],
        'jumlah_cpmk' => [
            'target' => 'jumlah_cpmk',
            'mode' => 'exact',
        ],
        'jumlah_sub_cpmk' => [
            'target' => 'jumlah_sub_cpmk',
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