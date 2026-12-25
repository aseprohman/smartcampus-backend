<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class CpJadwalConfigMainSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'key_config' => [
            'target' => 'key_config',
            'mode' => 'text',
        ],
        'value_char' => [
            'target' => 'value_char',
            'mode' => 'text',
        ],
        'value_int' => [
            'target' => 'value_int',
            'mode' => 'exact',
        ],
        'value_bool' => [
            'target' => 'value_bool',
            'mode' => 'exact',
        ],
        'value_jam' => [
            'target' => 'value_jam',
            'mode' => 'exact',
        ],
        'value_date' => [
            'target' => 'value_date',
            'mode' => 'exact',
        ],
        'label' => [
            'target' => 'label',
            'mode' => 'text',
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