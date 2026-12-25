<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class MKurikulumMatkulSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_kurikulum' => [
            'target' => 'id_kurikulum',
            'mode' => 'exact',
        ],
        'id_matkul' => [
            'target' => 'id_matkul',
            'mode' => 'exact',
        ],
        'kode_matkul' => [
            'target' => 'matkul.kode',
            'mode' => 'text',
        ],
        'nama_matkul' => [
            'target' => 'matkul.nama_matkul_ind',
            'mode' => 'text',
        ],
        'semester' => [
            'target' => 'semester',
            'mode' => 'exact',
        ],
        'info' => [
            'target' => 'info',
            'mode' => 'exact',
        ],
        'is_upload' => [
            'target' => 'is_upload',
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
