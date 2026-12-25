<?php

namespace App\Modules\Akademik\Domain\Support\Dosen;

final class DosenMatkulSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_dosen' => [
            'target' => 'id_dosen',
            'mode' => 'exact',
        ],
        'id_matkul' => [
            'target' => 'id_matkul',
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