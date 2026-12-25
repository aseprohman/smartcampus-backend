<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwProgramKuliahResumeSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'nama_prodi' => 'nama_prodi',
        'angkatan' => 'angkatan',
        'kelas_program' => 'kelas_program',
        'kurikulum' => 'kurikulum',
        'is_active' => 'is_active',
        'jumlah_mahasiswa' => 'jumlah_mahasiswa',
        'jumlah_rombel' => 'jumlah_rombel',
        'matkul_no_pengampu' => 'matkul_no_pengampu',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',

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