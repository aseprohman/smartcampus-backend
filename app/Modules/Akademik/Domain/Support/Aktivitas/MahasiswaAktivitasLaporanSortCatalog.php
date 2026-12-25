<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitasLaporanSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_mahasiswa_aktivitas' => 'id_mahasiswa_aktivitas',
        'tanggal' => 'tanggal',
        'is_akhir' => 'is_akhir',
        'id_file_laporan' => 'id_file_laporan',
        'is_approve_mentor' => 'is_approve_mentor',
        'is_approve_pembimbing' => 'is_approve_pembimbing',
        'notes' => 'notes',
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
