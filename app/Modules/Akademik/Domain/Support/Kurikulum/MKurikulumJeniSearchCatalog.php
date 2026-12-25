<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class MKurikulumJeniSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'jenis' => [
            'target' => 'jenis',
            'mode' => 'text',
        ],
        'keterangan' => [
            'target' => 'keterangan',
            'mode' => 'text',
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