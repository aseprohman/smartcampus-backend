<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class VwResumeIpSemesterSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa' => [
            'target' => 'id_mahasiswa',
            'mode' => 'exact',
        ],
        'nim' => [
            'target' => 'nim',
            'mode' => 'text',
        ],
        'nama' => [
            'target' => 'nama',
            'mode' => 'text',
        ],
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'kode_prodi' => [
            'target' => 'kode_prodi',
            'mode' => 'text',
        ],
        'prodi' => [
            'target' => 'prodi',
            'mode' => 'text',
        ],
        'id_prodi_kelas' => [
            'target' => 'id_prodi_kelas',
            'mode' => 'exact',
        ],
        'prodi_kelas' => [
            'target' => 'prodi_kelas',
            'mode' => 'text',
        ],
        'id_periode_masuk' => [
            'target' => 'id_periode_masuk',
            'mode' => 'exact',
        ],
        'tahun_angkatan' => [
            'target' => 'tahun_angkatan',
            'mode' => 'exact',
        ],
        'angkatan' => [
            'target' => 'angkatan',
            'mode' => 'text',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'tahun_akademik' => [
            'target' => 'tahun_akademik',
            'mode' => 'text',
        ],
        'semester_ke' => [
            'target' => 'semester_ke',
            'mode' => 'exact',
        ],
        'jumlah_matkul' => [
            'target' => 'jumlah_matkul',
            'mode' => 'exact',
        ],
        'jumlah_sks' => [
            'target' => 'jumlah_sks',
            'mode' => 'exact',
        ],
        'total_mutu' => [
            'target' => 'total_mutu',
            'mode' => 'exact',
        ],
        'ip_semester' => [
            'target' => 'ip_semester',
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