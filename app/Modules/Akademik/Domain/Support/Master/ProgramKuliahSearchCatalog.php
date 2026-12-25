<?php

namespace App\Modules\Akademik\Domain\Support\Master;

final class ProgramKuliahSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'is_active' => [
            'target' => 'is_active',
            'mode' => 'exact',
        ],
        'quotas' => [
            'target' => 'quotas',
            'mode' => 'exact',
        ],
        'info' => [
            'target' => 'info',
            'mode' => 'exact',
        ],
        'id_prodi_kelas' => [
            'target' => 'id_prodi_kelas',
            'mode' => 'exact',
        ],
        'id_kurikulum' => [
            'target' => 'id_kurikulum',
            'mode' => 'exact',
        ],
        'target_mahasiswa' => [
            'target' => 'target_mahasiswa',
            'mode' => 'exact',
        ],
        'jml_ikut_seleksi' => [
            'target' => 'jml_ikut_seleksi',
            'mode' => 'exact',
        ],
        'jml_lulus_seleksi' => [
            'target' => 'jml_lulus_seleksi',
            'mode' => 'exact',
        ],
        'jml_daftar_ulang' => [
            'target' => 'jml_daftar_ulang',
            'mode' => 'exact',
        ],
        'jml_mundur' => [
            'target' => 'jml_mundur',
            'mode' => 'exact',
        ],
        'jml_mgu_pertemuan' => [
            'target' => 'jml_mgu_pertemuan',
            'mode' => 'exact',
        ],
        'tgl_awal' => [
            'target' => 'tgl_awal',
            'mode' => 'exact',
        ],
        'tgl_akhir' => [
            'target' => 'tgl_akhir',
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