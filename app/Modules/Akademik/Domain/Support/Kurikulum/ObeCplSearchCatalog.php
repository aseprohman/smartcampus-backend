<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeCplSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_kurikulum' => [
            'target' => 'id_kurikulum',
            'mode' => 'exact',
        ],
        'kode' => [
            'target' => 'kode',
            'mode' => 'text',
        ],
        'id_obe_kategori' => [
            'target' => 'id_obe_kategori',
            'mode' => 'exact',
        ],
        'deskripsi' => [
            'target' => 'deskripsi',
            'mode' => 'text',
        ],
        'level_kkni' => [
            'target' => 'level_kkni',
            'mode' => 'exact',
        ],
        'taksonomi' => [
            'target' => 'taksonomi',
            'mode' => 'text',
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