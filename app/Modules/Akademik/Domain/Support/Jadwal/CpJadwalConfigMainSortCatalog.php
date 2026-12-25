<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class CpJadwalConfigMainSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'key_config' => 'key_config',
        'value_char' => 'value_char',
        'value_int' => 'value_int',
        'value_bool' => 'value_bool',
        'value_jam' => 'value_jam',
        'value_date' => 'value_date',
        'label' => 'label',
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