<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitasLogbookSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa_aktivitas_personel' => [
            'target' => 'id_mahasiswa_aktivitas_personel',
            'mode' => 'exact',
        ],
        'is_harian' => [
            'target' => 'is_harian',
            'mode' => 'exact',
        ],
        'tanggal' => [
            'target' => 'tanggal',
            'mode' => 'exact',
        ],
        'sampai' => [
            'target' => 'sampai',
            'mode' => 'exact',
        ],
        'uraian_aktivitas' => [
            'target' => 'uraian_aktivitas',
            'mode' => 'text',
        ],
        'kendala' => [
            'target' => 'kendala',
            'mode' => 'text',
        ],
        'notes' => [
            'target' => 'notes',
            'mode' => 'text',
        ],
        'is_hadir' => [
            'target' => 'is_hadir',
            'mode' => 'exact',
        ],
        'alasan_absen' => [
            'target' => 'alasan_absen',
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
