<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class CpJadwalConfigTimeSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'id_prodi_kelas' => [
            'target' => 'id_prodi_kelas',
            'mode' => 'exact',
        ],
        'id_hari' => [
            'target' => 'id_hari',
            'mode' => 'exact',
        ],
        'start_time' => [
            'target' => 'start_time',
            'mode' => 'exact',
        ],
        'end_time' => [
            'target' => 'end_time',
            'mode' => 'exact',
        ],
        'is_unlisted' => [
            'target' => 'is_unlisted',
            'mode' => 'exact',
        ],
        'id_ruangan' => [
            'target' => 'id_ruangan',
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