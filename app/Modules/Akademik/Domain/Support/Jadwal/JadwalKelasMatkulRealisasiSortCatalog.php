<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class JadwalKelasMatkulRealisasiSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_jadwal_kelas_matkul_planning' => 'id_jadwal_kelas_matkul_planning',
        'tanggal' => 'tanggal',
        'id_matkul' => 'id_matkul',
        'sks' => 'sks',
        'id_ruangan' => 'id_ruangan',
        'jam_start' => 'jam_start',
        'jam_end' => 'jam_end',
        'id_dosen_pengawas' => 'id_dosen_pengawas',
        'is_uts' => 'is_uts',
        'is_uas' => 'is_uas',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
        'is_online' => 'is_online',
        'webinar' => 'webinar',
        'id_zoom_meeting' => 'id_zoom_meeting',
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