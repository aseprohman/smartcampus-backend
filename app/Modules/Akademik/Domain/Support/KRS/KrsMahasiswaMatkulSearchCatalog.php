<?php

namespace App\Modules\Akademik\Domain\Support\KRS;

final class KrsMahasiswaMatkulSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_krs_mahasiswa' => [
            'target' => 'id_krs_mahasiswa',
            'mode' => 'exact',
        ],
        'id_matkul' => [
            'target' => 'id_matkul',
            'mode' => 'exact',
        ],
        'sks' => [
            'target' => 'sks',
            'mode' => 'exact',
        ],
        'id_jadwal_kelas_matkul' => [
            'target' => 'id_jadwal_kelas_matkul',
            'mode' => 'exact',
        ],
        'is_upload' => [
            'target' => 'is_upload',
            'mode' => 'exact',
        ],
        'is_approve' => [
            'target' => 'is_approve',
            'mode' => 'exact',
        ],
        'notes' => [
            'target' => 'notes',
            'mode' => 'text',
        ],
        'is_mbkm' => [
            'target' => 'is_mbkm',
            'mode' => 'exact',
        ],
        'status' => [
            'target' => 'status',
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