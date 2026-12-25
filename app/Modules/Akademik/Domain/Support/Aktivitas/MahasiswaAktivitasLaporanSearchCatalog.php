<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitasLaporanSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa_aktivitas' => [
            'target' => 'id_mahasiswa_aktivitas',
            'mode' => 'exact',
        ],
        'tanggal' => [
            'target' => 'tanggal',
            'mode' => 'exact',
        ],
        'is_akhir' => [
            'target' => 'is_akhir',
            'mode' => 'exact',
        ],
        'datas' => [
            'target' => 'datas',
            'mode' => 'exact',
        ],
        'id_file_laporan' => [
            'target' => 'id_file_laporan',
            'mode' => 'exact',
        ],
        'is_approve_mentor' => [
            'target' => 'is_approve_mentor',
            'mode' => 'exact',
        ],
        'is_approve_pembimbing' => [
            'target' => 'is_approve_pembimbing',
            'mode' => 'exact',
        ],
        'notes' => [
            'target' => 'notes',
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
