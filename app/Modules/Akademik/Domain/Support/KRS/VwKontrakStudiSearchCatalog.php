<?php

namespace App\Modules\Akademik\Domain\Support\KRS;

final class VwKontrakStudiSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa' => [
            'target' => 'id_mahasiswa',
            'mode' => 'exact',
        ],
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'prodi' => [
            'target' => 'prodi',
            'mode' => 'text',
        ],
        'id_prodi_kelas' => [
            'target' => 'id_prodi_kelas',
            'mode' => 'exact',
        ],
        'prodi_kelas' => [
            'target' => 'prodi_kelas',
            'mode' => 'text',
        ],
        'id_periode_masuk' => [
            'target' => 'id_periode_masuk',
            'mode' => 'exact',
        ],
        'angkatan' => [
            'target' => 'angkatan',
            'mode' => 'text',
        ],
        'nama' => [
            'target' => 'nama',
            'mode' => 'text',
        ],
        'nim' => [
            'target' => 'nim',
            'mode' => 'text',
        ],
        'id_krs_mahasiswa' => [
            'target' => 'id_krs_mahasiswa',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'status' => [
            'target' => 'status',
            'mode' => 'exact',
        ],
        'boleh_krs' => [
            'target' => 'boleh_krs',
            'mode' => 'exact',
        ],
        'id_status_mahasiswa' => [
            'target' => 'id_status_mahasiswa',
            'mode' => 'exact',
        ],
        'status_mahasiswa' => [
            'target' => 'status_mahasiswa',
            'mode' => 'text',
        ],
        'is_approve' => [
            'target' => 'is_approve',
            'mode' => 'exact',
        ],
        'is_mbkm' => [
            'target' => 'is_mbkm',
            'mode' => 'exact',
        ],
        'tgl_approve' => [
            'target' => 'tgl_approve',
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