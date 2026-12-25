<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class VwSummaryProfilMatkulSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_profil_lulusan' => [
            'target' => 'id_profil_lulusan',
            'mode' => 'exact',
        ],
        'id_kurikulum' => [
            'target' => 'id_kurikulum',
            'mode' => 'exact',
        ],
        'kode_profil_lulusan' => [
            'target' => 'kode_profil_lulusan',
            'mode' => 'text',
        ],
        'profil_lulusan' => [
            'target' => 'profil_lulusan',
            'mode' => 'text',
        ],
        'semester' => [
            'target' => 'semester',
            'mode' => 'exact',
        ],
        'id_kurikulum_matkul' => [
            'target' => 'id_kurikulum_matkul',
            'mode' => 'exact',
        ],
        'id_matkul' => [
            'target' => 'id_matkul',
            'mode' => 'exact',
        ],
        'kode_matkul' => [
            'target' => 'kode_matkul',
            'mode' => 'text',
        ],
        'nama_matkul' => [
            'target' => 'nama_matkul',
            'mode' => 'text',
        ],
        'sks' => [
            'target' => 'sks',
            'mode' => 'exact',
        ],
        'jumlah_cpl' => [
            'target' => 'jumlah_cpl',
            'mode' => 'exact',
        ],
        'kode_cpl' => [
            'target' => 'kode_cpl',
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