<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitasLogbookDokumentasiSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa_aktivitas_logbook' => [
            'target' => 'id_mahasiswa_aktivitas_logbook',
            'mode' => 'exact',
        ],
        'id_file' => [
            'target' => 'id_file',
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