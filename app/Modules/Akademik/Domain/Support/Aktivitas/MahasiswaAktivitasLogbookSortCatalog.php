<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitasLogbookSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_mahasiswa_aktivitas_personel' => 'id_mahasiswa_aktivitas_personel',
        'is_harian' => 'is_harian',
        'tanggal' => 'tanggal',
        'sampai' => 'sampai',
        'uraian_aktivitas' => 'uraian_aktivitas',
        'kendala' => 'kendala',
        'notes' => 'notes',
        'is_hadir' => 'is_hadir',
        'alasan_absen' => 'alasan_absen',
        'created_by' => 'created_by',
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
