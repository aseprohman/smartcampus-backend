<?php

namespace App\Modules\Akademik\Domain\Support\Kalender;

final class KalenderAkademikSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_tahun_akademik' => ['target' => 'id_tahun_akademik', 'mode' => 'exact'],
        'id_agenda_akademik' => ['target' => 'id_agenda_akademik', 'mode' => 'exact'],
        'keterangan' => ['target' => 'keterangan', 'mode' => 'text'],
        'periode_start' => ['target' => 'periode_start', 'mode' => 'exact'],
        'periode_end' => ['target' => 'periode_end', 'mode' => 'exact'],
    ];

    public static function searchableMap(): array
    {
        return self::SEARCHABLE_MAP;
    }

    public static function searchableKeys(): array
    {
        return array_keys(self::SEARCHABLE_MAP);
    }
}
