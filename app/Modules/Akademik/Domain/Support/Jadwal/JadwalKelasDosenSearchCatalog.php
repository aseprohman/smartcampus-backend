<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class JadwalKelasDosenSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_jadwal_kelas_matkul' => [
            'target' => 'id_jadwal_kelas_matkul',
            'mode' => 'exact',
        ],
        'id_dosen' => [
            'target' => 'id_dosen',
            'mode' => 'exact',
        ],
        'is_primary' => [
            'target' => 'is_primary',
            'mode' => 'exact',
        ],
        'is_upload' => [
            'target' => 'is_upload',
            'mode' => 'exact',
        ],
        'id_aktivitas_mengajar' => [
            'target' => 'id_aktivitas_mengajar',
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