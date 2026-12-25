<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeCplSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_kurikulum' => 'id_kurikulum',
        'kode' => 'kode',
        'id_obe_kategori' => 'id_obe_kategori',
        'deskripsi' => 'deskripsi',
        'level_kkni' => 'level_kkni',
        'taksonomi' => 'taksonomi',
        'urutan' => 'urutan',
        'is_active' => 'is_active',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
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