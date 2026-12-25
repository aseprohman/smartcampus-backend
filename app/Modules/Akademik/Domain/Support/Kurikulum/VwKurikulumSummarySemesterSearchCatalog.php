<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwKurikulumSummarySemesterSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_kurikulum' => [
            'target' => 'id_kurikulum',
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
        'semester' => [
            'target' => 'semester',
            'mode' => 'exact',
        ],
        'jumlah_matkul' => [
            'target' => 'jumlah_matkul',
            'mode' => 'exact',
        ],
        'total_sks' => [
            'target' => 'total_sks',
            'mode' => 'exact',
        ],
        'total_sks_teori' => [
            'target' => 'total_sks_teori',
            'mode' => 'exact',
        ],
        'total_sks_praktikum' => [
            'target' => 'total_sks_praktikum',
            'mode' => 'exact',
        ],
        'total_sks_praktikum_lapangan' => [
            'target' => 'total_sks_praktikum_lapangan',
            'mode' => 'exact',
        ],
        'total_sks_simulasi' => [
            'target' => 'total_sks_simulasi',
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