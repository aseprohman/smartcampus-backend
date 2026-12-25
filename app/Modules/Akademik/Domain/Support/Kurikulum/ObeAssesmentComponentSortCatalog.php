<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeAssesmentComponentSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_obe_rps' => 'id_obe_rps',
        'id_obe_metode_assesment' => 'id_obe_metode_assesment',
        'bobot_nilai_akhir' => 'bobot_nilai_akhir',
        'skor_maksimal' => 'skor_maksimal',
        'is_rubric_based' => 'is_rubric_based',
        'is_group_task' => 'is_group_task',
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