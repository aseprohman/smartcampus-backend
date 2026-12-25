<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwSummaryProfilLulusanSortCatalog
{
    private const SORTABLE_MAP = [
        'id_obe_profil_lulusan' => 'id_obe_profil_lulusan',
        'id_kurikulum' => 'id_kurikulum',
        'kode_profil_lulusan' => 'kode_profil_lulusan',
        'profil_lulusan' => 'profil_lulusan',
        'deskripsi' => 'deskripsi',
        'is_active' => 'is_active',
        'jumlah_cpl' => 'jumlah_cpl',
        'jumlah_mata_kuliah' => 'jumlah_mata_kuliah',
        'jumlah_sks' => 'jumlah_sks',
        'jumlah_cpmk' => 'jumlah_cpmk',
        'jumlah_sub_cpmk' => 'jumlah_sub_cpmk',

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