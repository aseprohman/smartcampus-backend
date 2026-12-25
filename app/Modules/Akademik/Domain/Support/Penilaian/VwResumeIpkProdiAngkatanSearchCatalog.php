<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class VwResumeIpkProdiAngkatanSearchCatalog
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
        'jumlah_mahasiswa' => [
            'target' => 'jumlah_mahasiswa',
            'mode' => 'exact',
        ],
        'ipk_tertinggi' => [
            'target' => 'ipk_tertinggi',
            'mode' => 'exact',
        ],
        'mahasiswa_ipk_tertinggi' => [
            'target' => 'mahasiswa_ipk_tertinggi',
            'mode' => 'exact',
        ],
        'ipk_terendah' => [
            'target' => 'ipk_terendah',
            'mode' => 'exact',
        ],
        'mahasiswa_ipk_terendah' => [
            'target' => 'mahasiswa_ipk_terendah',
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