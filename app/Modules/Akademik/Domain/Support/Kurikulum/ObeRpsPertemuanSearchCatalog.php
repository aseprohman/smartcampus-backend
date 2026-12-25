<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeRpsPertemuanSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_obe_rps' => [
            'target' => 'id_obe_rps',
            'mode' => 'exact',
        ],
        'minggu_ke' => [
            'target' => 'minggu_ke',
            'mode' => 'exact',
        ],
        'materi' => [
            'target' => 'materi',
            'mode' => 'text',
        ],
        'metode' => [
            'target' => 'metode',
            'mode' => 'text',
        ],
        'aktivitas' => [
            'target' => 'aktivitas',
            'mode' => 'text',
        ],
        'estimasi_waktu' => [
            'target' => 'estimasi_waktu',
            'mode' => 'exact',
        ],
        'is_assesment' => [
            'target' => 'is_assesment',
            'mode' => 'exact',
        ],
        'id_obe_metode_assesment' => [
            'target' => 'id_obe_metode_assesment',
            'mode' => 'exact',
        ],
        'is_group_based' => [
            'target' => 'is_group_based',
            'mode' => 'exact',
        ],
        'is_rubric_based' => [
            'target' => 'is_rubric_based',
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