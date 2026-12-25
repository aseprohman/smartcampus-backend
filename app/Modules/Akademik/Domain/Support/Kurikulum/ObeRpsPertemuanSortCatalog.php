<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeRpsPertemuanSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_obe_rps' => 'id_obe_rps',
        'minggu_ke' => 'minggu_ke',
        'materi' => 'materi',
        'metode' => 'metode',
        'aktivitas' => 'aktivitas',
        'estimasi_waktu' => 'estimasi_waktu',
        'is_assesment' => 'is_assesment',
        'id_obe_metode_assesment' => 'id_obe_metode_assesment',
        'is_group_based' => 'is_group_based',
        'is_rubric_based' => 'is_rubric_based',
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