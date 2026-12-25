<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwSummaryProfilMatkulSortCatalog
{
    private const SORTABLE_MAP = [
        'id_profil_lulusan' => 'id_profil_lulusan',
        'id_kurikulum' => 'id_kurikulum',
        'kode_profil_lulusan' => 'kode_profil_lulusan',
        'profil_lulusan' => 'profil_lulusan',
        'semester' => 'semester',
        'id_kurikulum_matkul' => 'id_kurikulum_matkul',
        'id_matkul' => 'id_matkul',
        'kode_matkul' => 'kode_matkul',
        'nama_matkul' => 'nama_matkul',
        'sks' => 'sks',
        'jumlah_cpl' => 'jumlah_cpl',
        'kode_cpl' => 'kode_cpl',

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