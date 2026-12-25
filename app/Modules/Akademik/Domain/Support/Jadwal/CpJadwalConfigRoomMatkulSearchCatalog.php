<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class CpJadwalConfigRoomMatkulSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'start_time' => [
            'target' => 'start_time',
            'mode' => 'exact',
        ],
        'end_time' => [
            'target' => 'end_time',
            'mode' => 'exact',
        ],
        'id_ruangan' => [
            'target' => 'id_ruangan',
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