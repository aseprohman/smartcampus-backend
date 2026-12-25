<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class MMatkulSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'kode' => [
            'target' => 'kode',
            'mode' => 'text',
        ],
        'nama_matkul_ind' => [
            'target' => 'nama_matkul_ind',
            'mode' => 'text',
        ],
        'singkatan_matkul_ind' => [
            'target' => 'singkatan_matkul_ind',
            'mode' => 'text',
        ],
        'nama_matkul_eng' => [
            'target' => 'nama_matkul_eng',
            'mode' => 'text',
        ],
        'singkatan_matkul_eng' => [
            'target' => 'singkatan_matkul_eng',
            'mode' => 'text',
        ],
        'sks_teori' => [
            'target' => 'sks_teori',
            'mode' => 'exact',
        ],
        'sks_praktikum' => [
            'target' => 'sks_praktikum',
            'mode' => 'exact',
        ],
        'sks_praktikum_lapangan' => [
            'target' => 'sks_praktikum_lapangan',
            'mode' => 'exact',
        ],
        'is_active' => [
            'target' => 'is_active',
            'mode' => 'exact',
        ],
        'min_bobot' => [
            'target' => 'min_bobot',
            'mode' => 'exact',
        ],
        'id_matkul_sifat' => [
            'target' => 'id_matkul_sifat',
            'mode' => 'exact',
        ],
        'id_matkul_kelompok' => [
            'target' => 'id_matkul_kelompok',
            'mode' => 'exact',
        ],
        'id_kurikulum_jenis' => [
            'target' => 'id_kurikulum_jenis',
            'mode' => 'exact',
        ],
        'info' => [
            'target' => 'info',
            'mode' => 'exact',
        ],
        'sks_simulasi' => [
            'target' => 'sks_simulasi',
            'mode' => 'exact',
        ],
        'min_ipk' => [
            'target' => 'min_ipk',
            'mode' => 'exact',
        ],
        'jml_pertemuan' => [
            'target' => 'jml_pertemuan',
            'mode' => 'exact',
        ],
        'semester' => [
            'target' => 'semester',
            'mode' => 'exact',
        ],
        'ada_sap' => [
            'target' => 'ada_sap',
            'mode' => 'exact',
        ],
        'ada_silabus' => [
            'target' => 'ada_silabus',
            'mode' => 'exact',
        ],
        'ada_bahan_ajar' => [
            'target' => 'ada_bahan_ajar',
            'mode' => 'exact',
        ],
        'ada_acara_praktek' => [
            'target' => 'ada_acara_praktek',
            'mode' => 'exact',
        ],
        'ada_diktat' => [
            'target' => 'ada_diktat',
            'mode' => 'exact',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
            'mode' => 'text',
        ],
        'is_change' => [
            'target' => 'is_change',
            'mode' => 'exact',
        ],
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'is_wajib' => [
            'target' => 'is_wajib',
            'mode' => 'exact',
        ],
        'is_matkul_praktikum' => [
            'target' => 'is_matkul_praktikum',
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