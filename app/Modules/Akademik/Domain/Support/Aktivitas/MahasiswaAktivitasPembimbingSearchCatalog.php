<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitasPembimbingSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa_aktivitas' => [
            'target' => 'id_mahasiswa_aktivitas',
            'mode' => 'exact',
        ],
        'id_pembimbing' => [
            'target' => 'id_pembimbing',
            'mode' => 'exact',
        ],
        'pembimbing_ke' => [
            'target' => 'pembimbing_ke',
            'mode' => 'exact',
        ],
        'id_kategori_kegiatan' => [
            'target' => 'id_kategori_kegiatan',
            'mode' => 'exact',
        ],
        'is_upload' => [
            'target' => 'is_upload',
            'mode' => 'exact',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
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
