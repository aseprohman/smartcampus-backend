<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class CpJadwalConfigTimeSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_prodi' => 'id_prodi',
        'id_prodi_kelas' => 'id_prodi_kelas',
        'id_hari' => 'id_hari',
        'start_time' => 'start_time',
        'end_time' => 'end_time',
        'is_unlisted' => 'is_unlisted',
        'id_ruangan' => 'id_ruangan',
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