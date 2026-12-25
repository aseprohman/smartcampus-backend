<?php

namespace App\Modules\Akademik\Domain\Support\Master;

final class MPerguruanTinggiSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'kode' => [
            'target' => 'kode',
            'mode' => 'text',
        ],
        'nama_pt' => [
            'target' => 'nama_pt',
            'mode' => 'text',
        ],
        'nama_singkat' => [
            'target' => 'nama_singkat',
            'mode' => 'text',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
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