<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeBahanKajianSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_kurikulum' => [
            'target' => 'id_kurikulum',
            'mode' => 'exact',
        ],
        'nama_bahan_kajian' => [
            'target' => 'nama_bahan_kajian',
            'mode' => 'text',
        ],
        'deskripsi' => [
            'target' => 'deskripsi',
            'mode' => 'text',
        ],
        'kelompok' => [
            'target' => 'kelompok',
            'mode' => 'text',
        ],
        'id_file' => [
            'target' => 'id_file',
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