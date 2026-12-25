<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeRpSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_kurikulum_matkul' => [
            'target' => 'id_kurikulum_matkul',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'id_kurikulum' => [
            'target' => 'kurikulumMatkul.id_kurikulum',
            'mode' => 'exact',
        ],
        'id_dosen_staff_penyusun' => [
            'target' => 'id_dosen_staff_penyusun',
            'mode' => 'exact',
        ],
        'kode_dokumen' => [
            'target' => 'kode_dokumen',
            'mode' => 'text',
        ],
        'versi' => [
            'target' => 'versi',
            'mode' => 'text',
        ],
        'deskripsi' => [
            'target' => 'deskripsi',
            'mode' => 'text',
        ],
        'pustaka' => [
            'target' => 'pustaka',
            'mode' => 'exact',
        ],
        'status' => [
            'target' => 'status',
            'mode' => 'text',
        ],
        'id_dosen_staff_approved_by' => [
            'target' => 'id_dosen_staff_approved_by',
            'mode' => 'exact',
        ],
        'approved_at' => [
            'target' => 'approved_at',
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
