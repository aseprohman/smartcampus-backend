<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class MMatkulSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'kode' => 'kode',
        'nama_matkul_ind' => 'nama_matkul_ind',
        'singkatan_matkul_ind' => 'singkatan_matkul_ind',
        'nama_matkul_eng' => 'nama_matkul_eng',
        'singkatan_matkul_eng' => 'singkatan_matkul_eng',
        'sks_teori' => 'sks_teori',
        'sks_praktikum' => 'sks_praktikum',
        'sks_praktikum_lapangan' => 'sks_praktikum_lapangan',
        'is_active' => 'is_active',
        'min_bobot' => 'min_bobot',
        'id_matkul_sifat' => 'id_matkul_sifat',
        'id_matkul_kelompok' => 'id_matkul_kelompok',
        'id_kurikulum_jenis' => 'id_kurikulum_jenis',
        'sks_simulasi' => 'sks_simulasi',
        'min_ipk' => 'min_ipk',
        'jml_pertemuan' => 'jml_pertemuan',
        'semester' => 'semester',
        'ada_sap' => 'ada_sap',
        'ada_silabus' => 'ada_silabus',
        'ada_bahan_ajar' => 'ada_bahan_ajar',
        'ada_acara_praktek' => 'ada_acara_praktek',
        'ada_diktat' => 'ada_diktat',
        'id_feeder' => 'id_feeder',
        'is_change' => 'is_change',
        'id_prodi' => 'id_prodi',
        'is_wajib' => 'is_wajib',
        'is_matkul_praktikum' => 'is_matkul_praktikum',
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