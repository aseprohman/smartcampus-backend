<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class StudiTranskripNilaiSortCatalog
{
    private const SORTABLE_MAP = [
        'id_matkul' => 'id_matkul',
        'bobot' => 'bobot',
        'grade' => 'grade',
        'is_lulus' => 'is_lulus',
        'semester' => 'semester',
        'id_studi_transkrip' => 'id_studi_transkrip',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
        'nilai' => 'nilai',
        'sks' => 'sks',
        'id_konversi_aktivitas' => 'id_konversi_aktivitas',
        'id_nilai_transfer' => 'id_nilai_transfer',
        'id_jadwal_kelas_matkul' => 'id_jadwal_kelas_matkul',
        'id' => 'id',
        'id_mahasiswa' => 'id_mahasiswa',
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