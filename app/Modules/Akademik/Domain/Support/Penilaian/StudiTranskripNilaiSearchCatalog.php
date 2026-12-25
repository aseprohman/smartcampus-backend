<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class StudiTranskripNilaiSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_matkul' => [
            'target' => 'id_matkul',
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
        'semester' => [
            'target' => 'semester',
            'mode' => 'exact',
        ],
        'id_studi_transkrip' => [
            'target' => 'id_studi_transkrip',
            'mode' => 'exact',
        ],
        'nilai' => [
            'target' => 'nilai',
            'mode' => 'exact',
        ],
        'sks' => [
            'target' => 'sks',
            'mode' => 'exact',
        ],
        'id_konversi_aktivitas' => [
            'target' => 'id_konversi_aktivitas',
            'mode' => 'text',
        ],
        'id_nilai_transfer' => [
            'target' => 'id_nilai_transfer',
            'mode' => 'text',
        ],
        'id_jadwal_kelas_matkul' => [
            'target' => 'id_jadwal_kelas_matkul',
            'mode' => 'exact',
        ],
        'id_mahasiswa' => [
            'target' => 'id_mahasiswa',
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