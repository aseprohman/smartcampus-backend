<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeRpSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_kurikulum_matkul' => 'id_kurikulum_matkul',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'id_dosen_staff_penyusun' => 'id_dosen_staff_penyusun',
        'kode_dokumen' => 'kode_dokumen',
        'versi' => 'versi',
        'deskripsi' => 'deskripsi',
        'status' => 'status',
        'id_dosen_staff_approved_by' => 'id_dosen_staff_approved_by',
        'approved_at' => 'approved_at',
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