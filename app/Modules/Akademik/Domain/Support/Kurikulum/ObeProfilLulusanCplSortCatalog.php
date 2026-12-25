<?php

namespace App\Modules\Akademik\Domain\Support\Kurikulum;

final class ObeProfilLulusanCplSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_obe_profil_lulusan' => 'id_obe_profil_lulusan',
        'id_obe_cpl' => 'id_obe_cpl',
        'bobot_kontribusi' => 'bobot_kontribusi',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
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