<?php

namespace App\Modules\Akademik\Domain\Support\KRS;

final class VwKontrakStudiSortCatalog
{
    private const SORTABLE_MAP = [
        'id_mahasiswa' => 'id_mahasiswa',
        'id_prodi' => 'id_prodi',
        'prodi' => 'prodi',
        'id_prodi_kelas' => 'id_prodi_kelas',
        'prodi_kelas' => 'prodi_kelas',
        'id_periode_masuk' => 'id_periode_masuk',
        'angkatan' => 'angkatan',
        'nama' => 'nama',
        'nim' => 'nim',
        'id_krs_mahasiswa' => 'id_krs_mahasiswa',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'status' => 'status',
        'boleh_krs' => 'boleh_krs',
        'id_status_mahasiswa' => 'id_status_mahasiswa',
        'status_mahasiswa' => 'status_mahasiswa',
        'is_approve' => 'is_approve',
        'is_mbkm' => 'is_mbkm',
        'tgl_approve' => 'tgl_approve',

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