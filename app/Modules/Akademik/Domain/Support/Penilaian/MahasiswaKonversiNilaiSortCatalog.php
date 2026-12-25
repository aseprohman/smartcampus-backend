<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class MahasiswaKonversiNilaiSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_mahasiswa_konversi' => 'id_mahasiswa_konversi',
        'kode_mk_asal' => 'kode_mk_asal',
        'mk_asal' => 'mk_asal',
        'sks_asal' => 'sks_asal',
        'nilai_asal' => 'nilai_asal',
        'id_matkul' => 'id_matkul',
        'nilai' => 'nilai',
        'grade' => 'grade',
        'sks' => 'sks',
        'nilai_huruf_asal' => 'nilai_huruf_asal',
        'id_feeder' => 'id_feeder',
        'id_transfer' => 'id_transfer',
        'id_konversi_aktivitas' => 'id_konversi_aktivitas',
        'id_anggota' => 'id_anggota',
        'is_kampus_merdeka' => 'is_kampus_merdeka',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'is_upload' => 'is_upload',
        'nilai_angka' => 'nilai_angka',
        'is_copy' => 'is_copy',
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