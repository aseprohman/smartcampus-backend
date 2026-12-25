<?php

namespace App\Modules\Akademik\Domain\Support\Master;

final class MNilaiBobotSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'nilai_min' => [
            'target' => 'nilai_min',
            'mode' => 'exact',
        ],
        'nilai_max' => [
            'target' => 'nilai_max',
            'mode' => 'exact',
        ],
        'bobot' => [
            'target' => 'bobot',
            'mode' => 'exact',
        ],
        'grade' => [
            'target' => 'grade',
            'mode' => 'text',
        ],
        'predikat_ind' => [
            'target' => 'predikat_ind',
            'mode' => 'text',
        ],
        'predikat_eng' => [
            'target' => 'predikat_eng',
            'mode' => 'text',
        ],
        'is_lulus' => [
            'target' => 'is_lulus',
            'mode' => 'exact',
        ],
        'tgl_mulai' => [
            'target' => 'tgl_mulai',
            'mode' => 'exact',
        ],
        'tgl_akhir' => [
            'target' => 'tgl_akhir',
            'mode' => 'exact',
        ],
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
            'mode' => 'text',
        ],
        'is_upload' => [
            'target' => 'is_upload',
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
