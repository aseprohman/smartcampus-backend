<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class VwResumeIpSemesterSortCatalog
{
    private const SORTABLE_MAP = [
        'id_mahasiswa' => 'id_mahasiswa',
        'nim' => 'nim',
        'nama' => 'nama',
        'id_prodi' => 'id_prodi',
        'kode_prodi' => 'kode_prodi',
        'prodi' => 'prodi',
        'id_prodi_kelas' => 'id_prodi_kelas',
        'prodi_kelas' => 'prodi_kelas',
        'id_periode_masuk' => 'id_periode_masuk',
        'tahun_angkatan' => 'tahun_angkatan',
        'angkatan' => 'angkatan',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'tahun_akademik' => 'tahun_akademik',
        'semester_ke' => 'semester_ke',
        'jumlah_matkul' => 'jumlah_matkul',
        'jumlah_sks' => 'jumlah_sks',
        'total_mutu' => 'total_mutu',
        'ip_semester' => 'ip_semester',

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