<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class JadwalKelasMatkulRealisasiSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_jadwal_kelas_matkul_planning' => [
            'target' => 'id_jadwal_kelas_matkul_planning',
            'mode' => 'exact',
        ],
        'id_jadwal_kelas_matkul' => [
            'target' => 'planning.id_jadwal_kelas_matkul',
            'mode' => 'exact',
        ],
        'id_prodi' => [
            'target' => 'planning.jadwalKelasMatkul.id_prodi',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'planning.jadwalKelasMatkul.id_tahun_akademik',
            'mode' => 'exact',
        ],
        'id_prodi_kelas' => [
            'target' => 'planning.jadwalKelasMatkul.id_prodi_kelas',
            'mode' => 'exact',
        ],
        'tanggal' => [
            'target' => 'tanggal',
            'mode' => 'exact',
        ],
        'id_matkul' => [
            'target' => 'id_matkul',
            'mode' => 'exact',
        ],
        'sks' => [
            'target' => 'sks',
            'mode' => 'exact',
        ],
        'id_ruangan' => [
            'target' => 'id_ruangan',
            'mode' => 'exact',
        ],
        'jam_start' => [
            'target' => 'jam_start',
            'mode' => 'exact',
        ],
        'jam_end' => [
            'target' => 'jam_end',
            'mode' => 'exact',
        ],
        'id_dosen_pengawas' => [
            'target' => 'id_dosen_pengawas',
            'mode' => 'exact',
        ],
        'is_uts' => [
            'target' => 'is_uts',
            'mode' => 'exact',
        ],
        'is_uas' => [
            'target' => 'is_uas',
            'mode' => 'exact',
        ],
        'is_online' => [
            'target' => 'is_online',
            'mode' => 'exact',
        ],
        'webinar' => [
            'target' => 'webinar',
            'mode' => 'text',
        ],
        'id_zoom_meeting' => [
            'target' => 'id_zoom_meeting',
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
