<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class VwSummaryJadwalSemesterSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'tahun_akademik' => [
            'target' => 'tahun_akademik',
            'mode' => 'text',
        ],
        'prodi' => [
            'target' => 'prodi',
            'mode' => 'text',
        ],
        'prodi_kelas' => [
            'target' => 'prodi_kelas',
            'mode' => 'text',
        ],
        'jumlah_rombel' => [
            'target' => 'jumlah_rombel',
            'mode' => 'exact',
        ],
        'jumlah_kelas' => [
            'target' => 'jumlah_kelas',
            'mode' => 'exact',
        ],
        'jumlah_matkul' => [
            'target' => 'jumlah_matkul',
            'mode' => 'exact',
        ],
        'jumlah_sks' => [
            'target' => 'jumlah_sks',
            'mode' => 'exact',
        ],
        'jumlah_dosen' => [
            'target' => 'jumlah_dosen',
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