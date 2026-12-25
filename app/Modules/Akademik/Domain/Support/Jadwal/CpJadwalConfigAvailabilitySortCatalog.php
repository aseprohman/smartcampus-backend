<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class CpJadwalConfigAvailabilitySortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_dosen' => 'id_dosen',
        'id_hari' => 'id_hari',
        'start_time' => 'start_time',
        'end_time' => 'end_time',
        'is_available' => 'is_available',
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