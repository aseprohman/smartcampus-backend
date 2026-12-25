<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitasPersonelSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_mahasiswa_aktivitas' => 'id_mahasiswa_aktivitas',
        'id_mahasiswa' => 'id_mahasiswa',
        'jenis_peran' => 'jenis_peran',
        'id_feeder' => 'id_feeder',
        'nama_jenis_peran' => 'nama_jenis_peran',
        'id_anggota' => 'id_anggota',
        'is_upload' => 'is_upload',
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
