<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class VwIpkHistorisMahasiswaSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'tahun_akademik' => [
            'target' => 'tahun_akademik',
            'mode' => 'text',
        ],
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'kode_prodi' => [
            'target' => 'kode_prodi',
            'mode' => 'text',
        ],
        'prodi' => [
            'target' => 'prodi',
            'mode' => 'text',
        ],
        'id_periode_masuk' => [
            'target' => 'id_periode_masuk',
            'mode' => 'exact',
        ],
        'tahun_angkatan' => [
            'target' => 'tahun_angkatan',
            'mode' => 'exact',
        ],
        'angkatan' => [
            'target' => 'angkatan',
            'mode' => 'text',
        ],
        'id_mahasiswa' => [
            'target' => 'id_mahasiswa',
            'mode' => 'exact',
        ],
        'nim' => [
            'target' => 'nim',
            'mode' => 'text',
        ],
        'nama' => [
            'target' => 'nama',
            'mode' => 'text',
        ],
        'jumlah_matkul_ipk' => [
            'target' => 'jumlah_matkul_ipk',
            'mode' => 'exact',
        ],
        'jumlah_sks_ipk' => [
            'target' => 'jumlah_sks_ipk',
            'mode' => 'exact',
        ],
        'ipk' => [
            'target' => 'ipk',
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