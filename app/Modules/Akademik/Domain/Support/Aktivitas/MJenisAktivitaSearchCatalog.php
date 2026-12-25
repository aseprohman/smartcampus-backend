<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MJenisAktivitaSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'jenis_aktivitas' => [
            'target' => 'jenis_aktivitas',
            'mode' => 'text',
        ],
        'kampus_merdeka' => [
            'target' => 'kampus_merdeka',
            'mode' => 'exact',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
            'mode' => 'exact',
        ],
        'is_mbkm' => [
            'target' => 'is_mbkm',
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
