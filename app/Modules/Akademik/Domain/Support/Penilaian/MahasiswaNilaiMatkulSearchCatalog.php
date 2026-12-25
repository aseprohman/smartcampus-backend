<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class MahasiswaNilaiMatkulSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa' => [
            'target' => 'id_mahasiswa',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'id_matkul' => [
            'target' => 'id_matkul',
            'mode' => 'exact',
        ],
        'nilai' => [
            'target' => 'nilai',
            'mode' => 'exact',
        ],
        'bobot' => [
            'target' => 'bobot',
            'mode' => 'exact',
        ],
        'grade' => [
            'target' => 'grade',
            'mode' => 'text',
        ],
        'is_lulus' => [
            'target' => 'is_lulus',
            'mode' => 'exact',
        ],
        'is_publish' => [
            'target' => 'is_publish',
            'mode' => 'exact',
        ],
        'is_final' => [
            'target' => 'is_final',
            'mode' => 'exact',
        ],
        'semester' => [
            'target' => 'semester',
            'mode' => 'exact',
        ],
        'id_krs_mahasiswa_matkul' => [
            'target' => 'id_krs_mahasiswa_matkul',
            'mode' => 'exact',
        ],
        'is_upload' => [
            'target' => 'is_upload',
            'mode' => 'exact',
        ],
        'is_konversi' => [
            'target' => 'is_konversi',
            'mode' => 'exact',
        ],
        'id_mahasiswa_konversi_nilai' => [
            'target' => 'id_mahasiswa_konversi_nilai',
            'mode' => 'exact',
        ],
        'is_transfer' => [
            'target' => 'is_transfer',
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