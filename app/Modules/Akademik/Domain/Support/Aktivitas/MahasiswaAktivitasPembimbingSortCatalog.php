<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitasPembimbingSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_mahasiswa_aktivitas' => 'id_mahasiswa_aktivitas',
        'id_pembimbing' => 'id_pembimbing',
        'pembimbing_ke' => 'pembimbing_ke',
        'id_kategori_kegiatan' => 'id_kategori_kegiatan',
        'is_upload' => 'is_upload',
        'id_feeder' => 'id_feeder',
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
