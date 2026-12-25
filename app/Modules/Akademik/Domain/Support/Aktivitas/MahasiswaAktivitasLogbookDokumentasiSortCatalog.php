<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitasLogbookDokumentasiSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_mahasiswa_aktivitas_logbook' => 'id_mahasiswa_aktivitas_logbook',
        'id_file' => 'id_file',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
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