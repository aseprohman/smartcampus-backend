<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwProgramKuliahResumeSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id' => [
            'target' => 'id',
            'mode' => 'exact',
        ],
        'nama_prodi' => [
            'target' => 'nama_prodi',
            'mode' => 'text',
        ],
        'angkatan' => [
            'target' => 'angkatan',
            'mode' => 'exact',
        ],
        'kelas_program' => [
            'target' => 'kelas_program',
            'mode' => 'text',
        ],
        'kurikulum' => [
            'target' => 'kurikulum',
            'mode' => 'text',
        ],
        'is_active' => [
            'target' => 'is_active',
            'mode' => 'exact',
        ],
        'jumlah_mahasiswa' => [
            'target' => 'jumlah_mahasiswa',
            'mode' => 'exact',
        ],
        'jumlah_rombel' => [
            'target' => 'jumlah_rombel',
            'mode' => 'exact',
        ],
        'matkul_no_pengampu' => [
            'target' => 'matkul_no_pengampu',
            'mode' => 'exact',
        ],
        'created_at' => [
            'target' => 'created_at',
            'mode' => 'exact',
        ],
        'updated_at' => [
            'target' => 'updated_at',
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