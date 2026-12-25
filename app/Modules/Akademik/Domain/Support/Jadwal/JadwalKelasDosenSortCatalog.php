<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class JadwalKelasDosenSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_jadwal_kelas_matkul' => 'id_jadwal_kelas_matkul',
        'id_dosen' => 'id_dosen',
        'is_primary' => 'is_primary',
        'is_upload' => 'is_upload',
        'id_aktivitas_mengajar' => 'id_aktivitas_mengajar',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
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