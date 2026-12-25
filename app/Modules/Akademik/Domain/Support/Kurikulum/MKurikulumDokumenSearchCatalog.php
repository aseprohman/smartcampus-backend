<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class MKurikulumDokumenSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_kurikulum' => [
            'target' => 'id_kurikulum',
            'mode' => 'exact',
        ],
        'id_file' => [
            'target' => 'id_file',
            'mode' => 'exact',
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