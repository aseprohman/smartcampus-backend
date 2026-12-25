<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MJenisAktivitaSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'jenis_aktivitas' => 'jenis_aktivitas',
        'kampus_merdeka' => 'kampus_merdeka',
        'id_feeder' => 'id_feeder',
        'is_mbkm' => 'is_mbkm',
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
