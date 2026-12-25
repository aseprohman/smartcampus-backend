<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class MKurikulumSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_prodi' => 'id_prodi',
        'kurikulum' => 'kurikulum',
        'tahun' => 'tahun',
        'studi_ideal' => 'studi_ideal',
        'studi_max' => 'studi_max',
        'is_active' => 'is_active',
        'sks_wajib' => 'sks_wajib',
        'sks_pilihan' => 'sks_pilihan',
        'sks_lulus' => 'sks_lulus',
        'id_feeder' => 'id_feeder',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
        'mulai_berlaku' => 'mulai_berlaku',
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