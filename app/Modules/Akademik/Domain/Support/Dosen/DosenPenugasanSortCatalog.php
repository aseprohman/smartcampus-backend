<?php

namespace App\Modules\Akademik\Domain\Support\Dosen;

final class DosenPenugasanSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_dosen' => 'id_dosen',
        'nomor' => 'nomor',
        'tanggal' => 'tanggal',
        'tanggal_mulai' => 'tanggal_mulai',
        'tahun' => 'tahun',
        'tgl_create' => 'tgl_create',
        'tgl_ptk_keluar' => 'tgl_ptk_keluar',
        'id_stat_pegawai' => 'id_stat_pegawai',
        'id_jns_keluar' => 'id_jns_keluar',
        'id_ikatan_kerja' => 'id_ikatan_kerja',
        'id_registrasi_dosen' => 'id_registrasi_dosen',
        'id_prodi' => 'id_prodi',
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