<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitasPersonelSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa_aktivitas' => [
            'target' => 'id_mahasiswa_aktivitas',
            'mode' => 'exact',
        ],
        'id_mahasiswa' => [
            'target' => 'id_mahasiswa',
            'mode' => 'exact',
        ],
        'jenis_peran' => [
            'target' => 'jenis_peran',
            'mode' => 'exact',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
            'mode' => 'text',
        ],
        'nama_jenis_peran' => [
            'target' => 'nama_jenis_peran',
            'mode' => 'text',
        ],
        'id_anggota' => [
            'target' => 'id_anggota',
            'mode' => 'text',
        ],
        'is_upload' => [
            'target' => 'is_upload',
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
