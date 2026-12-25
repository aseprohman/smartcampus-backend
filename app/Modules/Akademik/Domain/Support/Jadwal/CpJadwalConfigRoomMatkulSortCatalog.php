<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class CpJadwalConfigRoomMatkulSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'start_time' => 'start_time',
        'end_time' => 'end_time',
        'id_ruangan' => 'id_ruangan',
        'id_matkul' => 'id_matkul',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
    ];

    /**
     * @return array<string, string>
     */
    public static function sortableMap(): array
    {
        return self::SORTABLE_MAP;
    }

    /**
     * @return list<string>
     */
    public static function sortableKeys(): array
    {
        return array_keys(self::SORTABLE_MAP);
    }
}