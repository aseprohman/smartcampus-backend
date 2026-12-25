<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeKategoriSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'kode' => [
            'target' => 'kode',
            'mode' => 'text',
        ],
        'kategori' => [
            'target' => 'kategori',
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