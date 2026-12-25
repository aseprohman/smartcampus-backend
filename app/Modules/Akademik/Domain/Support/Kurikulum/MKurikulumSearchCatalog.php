<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class MKurikulumSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'kurikulum' => [
            'target' => 'kurikulum',
            'mode' => 'text',
        ],
        'tahun' => [
            'target' => 'tahun',
            'mode' => 'exact',
        ],
        'studi_ideal' => [
            'target' => 'studi_ideal',
            'mode' => 'exact',
        ],
        'studi_max' => [
            'target' => 'studi_max',
            'mode' => 'exact',
        ],
        'info' => [
            'target' => 'info',
            'mode' => 'exact',
        ],
        'is_active' => [
            'target' => 'is_active',
            'mode' => 'exact',
        ],
        'sks_wajib' => [
            'target' => 'sks_wajib',
            'mode' => 'exact',
        ],
        'sks_pilihan' => [
            'target' => 'sks_pilihan',
            'mode' => 'exact',
        ],
        'sks_lulus' => [
            'target' => 'sks_lulus',
            'mode' => 'exact',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
            'mode' => 'text',
        ],
        'mulai_berlaku' => [
            'target' => 'mulai_berlaku',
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