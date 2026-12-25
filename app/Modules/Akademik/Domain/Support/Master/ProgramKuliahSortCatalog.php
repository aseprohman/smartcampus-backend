<?php

namespace App\Modules\Akademik\Domain\Support\Master;

final class ProgramKuliahSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_prodi' => 'id_prodi',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'is_active' => 'is_active',
        'quotas' => 'quotas',
        'id_prodi_kelas' => 'id_prodi_kelas',
        'id_kurikulum' => 'id_kurikulum',
        'target_mahasiswa' => 'target_mahasiswa',
        'jml_ikut_seleksi' => 'jml_ikut_seleksi',
        'jml_lulus_seleksi' => 'jml_lulus_seleksi',
        'jml_daftar_ulang' => 'jml_daftar_ulang',
        'jml_mundur' => 'jml_mundur',
        'jml_mgu_pertemuan' => 'jml_mgu_pertemuan',
        'tgl_awal' => 'tgl_awal',
        'tgl_akhir' => 'tgl_akhir',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
        'tahunAkademik.angkatan' => 'tahunAkademik.tahun_1',
        'prodi.prodi' => 'prodi.prodi',
        'prodiKelas.kelas' => 'prodiKelas.kelas'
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