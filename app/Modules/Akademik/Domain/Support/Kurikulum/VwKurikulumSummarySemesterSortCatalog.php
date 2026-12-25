<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwKurikulumSummarySemesterSortCatalog
{
    private const SORTABLE_MAP = [
        'id_kurikulum' => 'id_kurikulum',
        'kurikulum' => 'kurikulum',
        'id_prodi' => 'id_prodi',
        'prodi' => 'prodi',
        'semester' => 'semester',
        'jumlah_matkul' => 'jumlah_matkul',
        'total_sks' => 'total_sks',
        'total_sks_teori' => 'total_sks_teori',
        'total_sks_praktikum' => 'total_sks_praktikum',
        'total_sks_praktikum_lapangan' => 'total_sks_praktikum_lapangan',
        'total_sks_simulasi' => 'total_sks_simulasi',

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