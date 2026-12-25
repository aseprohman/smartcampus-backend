<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class VwSummaryJadwalSemesterSortCatalog
{
    private const SORTABLE_MAP = [
        'id_tahun_akademik' => 'id_tahun_akademik',
        'tahun_akademik' => 'tahun_akademik',
        'prodi' => 'prodi',
        'prodi_kelas' => 'prodi_kelas',
        'jumlah_rombel' => 'jumlah_rombel',
        'jumlah_kelas' => 'jumlah_kelas',
        'jumlah_matkul' => 'jumlah_matkul',
        'jumlah_sks' => 'jumlah_sks',
        'jumlah_dosen' => 'jumlah_dosen',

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