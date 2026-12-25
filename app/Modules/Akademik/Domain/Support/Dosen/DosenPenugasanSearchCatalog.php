<?php

namespace App\Modules\Akademik\Domain\Support\Dosen;

final class DosenPenugasanSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_dosen' => [
            'target' => 'id_dosen',
            'mode' => 'exact',
        ],
        'nomor' => [
            'target' => 'nomor',
            'mode' => 'text',
        ],
        'tanggal' => [
            'target' => 'tanggal',
            'mode' => 'exact',
        ],
        'tanggal_mulai' => [
            'target' => 'tanggal_mulai',
            'mode' => 'exact',
        ],
        'tahun' => [
            'target' => 'tahun',
            'mode' => 'exact',
        ],
        'tgl_create' => [
            'target' => 'tgl_create',
            'mode' => 'exact',
        ],
        'tgl_ptk_keluar' => [
            'target' => 'tgl_ptk_keluar',
            'mode' => 'exact',
        ],
        'id_stat_pegawai' => [
            'target' => 'id_stat_pegawai',
            'mode' => 'exact',
        ],
        'id_jns_keluar' => [
            'target' => 'id_jns_keluar',
            'mode' => 'exact',
        ],
        'id_ikatan_kerja' => [
            'target' => 'id_ikatan_kerja',
            'mode' => 'exact',
        ],
        'id_registrasi_dosen' => [
            'target' => 'id_registrasi_dosen',
            'mode' => 'text',
        ],
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'text',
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