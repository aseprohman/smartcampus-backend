<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeCpmkSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_kurikulum_matkul' => [
            'target' => 'id_kurikulum_matkul',
            'mode' => 'exact',
        ],
        'mKurikulumId' => [
            'target' => 'kurikulumMatkul.id_kurikulum',
            'mode' => 'exact',
        ],
        'kode' => [
            'target' => 'kode',
            'mode' => 'text',
        ],
        'deskripsi' => [
            'target' => 'deskripsi',
            'mode' => 'text',
        ],
        'indikator' => [
            'target' => 'indikator',
            'mode' => 'text',
        ],
        'bobot_cpl' => [
            'target' => 'bobot_cpl',
            'mode' => 'exact',
        ],
        'urutan' => [
            'target' => 'urutan',
            'mode' => 'exact',
        ],
        'is_active' => [
            'target' => 'is_active',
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
