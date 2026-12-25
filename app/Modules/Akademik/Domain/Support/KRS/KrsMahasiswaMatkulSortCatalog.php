<?php

namespace App\Modules\Akademik\Domain\Support\KRS;

final class KrsMahasiswaMatkulSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_krs_mahasiswa' => 'id_krs_mahasiswa',
        'id_matkul' => 'id_matkul',
        'sks' => 'sks',
        'id_jadwal_kelas_matkul' => 'id_jadwal_kelas_matkul',
        'is_upload' => 'is_upload',
        'is_approve' => 'is_approve',
        'notes' => 'notes',
        'is_mbkm' => 'is_mbkm',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
        'status' => 'status',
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