<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeProfilLulusanSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_kurikulum' => [
            'target' => 'id_kurikulum',
            'mode' => 'exact',
        ],
        'kode' => [
            'target' => 'kode',
            'mode' => 'text',
        ],
        'profil_lulusan' => [
            'target' => 'profil_lulusan',
            'mode' => 'text',
        ],
        'deskripsi' => [
            'target' => 'deskripsi',
            'mode' => 'text',
        ],
        'is_active' => [
            'target' => 'is_active',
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