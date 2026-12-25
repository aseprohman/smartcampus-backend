<?php

namespace App\Modules\Akademik\Domain\Support\Master;

final class MNilaiBobotSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'nilai_min' => 'nilai_min',
        'nilai_max' => 'nilai_max',
        'bobot' => 'bobot',
        'grade' => 'grade',
        'predikat_ind' => 'predikat_ind',
        'predikat_eng' => 'predikat_eng',
        'is_lulus' => 'is_lulus',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
        'tgl_mulai' => 'tgl_mulai',
        'tgl_akhir' => 'tgl_akhir',
        'id_prodi' => 'id_prodi',
        'id_feeder' => 'id_feeder',
        'is_upload' => 'is_upload',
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
