<?php

namespace App\Modules\Akademik\Domain\Support\Dosen;

final class DosenMengajarSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_dosen' => [
            'target' => 'id_dosen',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'id_matkul' => [
            'target' => 'id_matkul',
            'mode' => 'exact',
        ],
        'id_jadwal_kelas_matkul' => [
            'target' => 'id_jadwal_kelas_matkul',
            'mode' => 'exact',
        ],
        'nama_kelas' => [
            'target' => 'nama_kelas',
            'mode' => 'text',
        ],
        'rencana_pertemuan' => [
            'target' => 'rencana_pertemuan',
            'mode' => 'exact',
        ],
        'realisasi_pertemuan' => [
            'target' => 'realisasi_pertemuan',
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