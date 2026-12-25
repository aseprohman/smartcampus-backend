<?php

namespace App\Modules\Akademik\Domain\Support\Master;

final class MTahunAkademikSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'tahun_1' => [
            'target' => 'tahun_1',
            'mode' => 'exact',
        ],
        'tahun_2' => [
            'target' => 'tahun_2',
            'mode' => 'exact',
        ],
        'jenis' => [
            'target' => 'jenis',
            'mode' => 'exact',
        ],
        'is_active' => [
            'target' => 'is_active',
            'mode' => 'exact',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
            'mode' => 'text',
        ],
        'start_date' => [
            'target' => 'start_date',
            'mode' => 'exact',
        ],
        'end_date' => [
            'target' => 'end_date',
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