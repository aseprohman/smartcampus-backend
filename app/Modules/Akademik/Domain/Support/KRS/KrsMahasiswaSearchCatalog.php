<?php

namespace App\Modules\Akademik\Domain\Support\KRS;

final class KrsMahasiswaSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'id_mahasiswa' => [
            'target' => 'id_mahasiswa',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'is_approve' => [
            'target' => 'is_approve',
            'mode' => 'exact',
        ],
        'is_mbkm' => [
            'target' => 'is_mbkm',
            'mode' => 'exact',
        ],
        'keterangan' => [
            'target' => 'keterangan',
            'mode' => 'text',
        ],
        'tgl_approve' => [
            'target' => 'tgl_approve',
            'mode' => 'exact',
        ],
        'status' => [
            'target' => 'status',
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