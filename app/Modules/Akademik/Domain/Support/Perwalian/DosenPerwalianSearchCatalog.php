<?php

namespace App\Modules\Akademik\Domain\Support\Perwalian;

final class DosenPerwalianSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa' => [
            'target' => 'id_mahasiswa',
            'mode' => 'exact',
        ],
        'id_dosen' => [
            'target' => 'id_dosen',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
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