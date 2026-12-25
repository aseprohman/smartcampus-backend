<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class VwIpkHistorisMahasiswaSortCatalog
{
    private const SORTABLE_MAP = [
        'id_tahun_akademik' => 'id_tahun_akademik',
        'tahun_akademik' => 'tahun_akademik',
        'id_prodi' => 'id_prodi',
        'kode_prodi' => 'kode_prodi',
        'prodi' => 'prodi',
        'id_periode_masuk' => 'id_periode_masuk',
        'tahun_angkatan' => 'tahun_angkatan',
        'angkatan' => 'angkatan',
        'id_mahasiswa' => 'id_mahasiswa',
        'nim' => 'nim',
        'nama' => 'nama',
        'jumlah_matkul_ipk' => 'jumlah_matkul_ipk',
        'jumlah_sks_ipk' => 'jumlah_sks_ipk',
        'ipk' => 'ipk',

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