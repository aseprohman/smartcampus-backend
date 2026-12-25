<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class MahasiswaKonversiNilaiSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa_konversi' => [
            'target' => 'id_mahasiswa_konversi',
            'mode' => 'exact',
        ],
        'kode_mk_asal' => [
            'target' => 'kode_mk_asal',
            'mode' => 'text',
        ],
        'mk_asal' => [
            'target' => 'mk_asal',
            'mode' => 'text',
        ],
        'sks_asal' => [
            'target' => 'sks_asal',
            'mode' => 'exact',
        ],
        'nilai_asal' => [
            'target' => 'nilai_asal',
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
        'grade' => [
            'target' => 'grade',
            'mode' => 'text',
        ],
        'sks' => [
            'target' => 'sks',
            'mode' => 'exact',
        ],
        'nilai_huruf_asal' => [
            'target' => 'nilai_huruf_asal',
            'mode' => 'text',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
            'mode' => 'text',
        ],
        'id_transfer' => [
            'target' => 'id_transfer',
            'mode' => 'text',
        ],
        'id_konversi_aktivitas' => [
            'target' => 'id_konversi_aktivitas',
            'mode' => 'text',
        ],
        'id_anggota' => [
            'target' => 'id_anggota',
            'mode' => 'text',
        ],
        'is_kampus_merdeka' => [
            'target' => 'is_kampus_merdeka',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'is_upload' => [
            'target' => 'is_upload',
            'mode' => 'exact',
        ],
        'nilai_angka' => [
            'target' => 'nilai_angka',
            'mode' => 'exact',
        ],
        'is_copy' => [
            'target' => 'is_copy',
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