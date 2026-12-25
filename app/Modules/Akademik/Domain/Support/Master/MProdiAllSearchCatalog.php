<?php

namespace App\Modules\Akademik\Domain\Support\Master;

final class MProdiAllSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_perguruan_tinggi' => [
            'target' => 'id_perguruan_tinggi',
            'mode' => 'exact',
        ],
        'kode' => [
            'target' => 'kode',
            'mode' => 'text',
        ],
        'prodi' => [
            'target' => 'prodi',
            'mode' => 'text',
        ],
        'status' => [
            'target' => 'status',
            'mode' => 'text',
        ],
        'id_jenjang_pendidikan' => [
            'target' => 'id_jenjang_pendidikan',
            'mode' => 'exact',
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