<?php

namespace App\Modules\Akademik\Domain\Support\Master;

final class MPerguruanTinggiSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'kode' => 'kode',
        'nama_pt' => 'nama_pt',
        'nama_singkat' => 'nama_singkat',
        'id_feeder' => 'id_feeder',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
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