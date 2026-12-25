<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class MKurikulumBatasSkSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_kurikulum' => [
            'target' => 'id_kurikulum',
            'mode' => 'exact',
        ],
        'ipk_start' => [
            'target' => 'ipk_start',
            'mode' => 'exact',
        ],
        'ipk_end' => [
            'target' => 'ipk_end',
            'mode' => 'exact',
        ],
        'jml_sks' => [
            'target' => 'jml_sks',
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