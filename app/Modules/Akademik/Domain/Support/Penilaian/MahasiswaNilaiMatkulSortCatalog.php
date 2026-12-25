<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class MahasiswaNilaiMatkulSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_mahasiswa' => 'id_mahasiswa',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'id_matkul' => 'id_matkul',
        'nilai' => 'nilai',
        'bobot' => 'bobot',
        'grade' => 'grade',
        'is_lulus' => 'is_lulus',
        'is_publish' => 'is_publish',
        'is_final' => 'is_final',
        'semester' => 'semester',
        'id_krs_mahasiswa_matkul' => 'id_krs_mahasiswa_matkul',
        'is_upload' => 'is_upload',
        'is_konversi' => 'is_konversi',
        'id_mahasiswa_konversi_nilai' => 'id_mahasiswa_konversi_nilai',
        'is_transfer' => 'is_transfer',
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