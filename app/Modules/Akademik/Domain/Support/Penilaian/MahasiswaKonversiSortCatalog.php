<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class MahasiswaKonversiSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_mahasiswa' => 'id_mahasiswa',
        'is_valid' => 'is_valid',
        'id_pt_asal' => 'id_pt_asal',
        'id_prodi_all' => 'id_prodi_all',
        'notes' => 'notes',
        'id_mahasiswa_aktivitas' => 'id_mahasiswa_aktivitas',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
        'id_tahun_akademik' => 'id_tahun_akademik',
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