<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeAssesmentComponentSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_obe_rps' => [
            'target' => 'id_obe_rps',
            'mode' => 'exact',
        ],
        'id_obe_metode_assesment' => [
            'target' => 'id_obe_metode_assesment',
            'mode' => 'exact',
        ],
        'bobot_nilai_akhir' => [
            'target' => 'bobot_nilai_akhir',
            'mode' => 'exact',
        ],
        'skor_maksimal' => [
            'target' => 'skor_maksimal',
            'mode' => 'exact',
        ],
        'is_rubric_based' => [
            'target' => 'is_rubric_based',
            'mode' => 'exact',
        ],
        'is_group_task' => [
            'target' => 'is_group_task',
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