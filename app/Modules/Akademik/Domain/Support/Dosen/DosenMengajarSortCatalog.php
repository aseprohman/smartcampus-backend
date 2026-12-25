<?php

namespace App\Modules\Akademik\Domain\Support\Dosen;

final class DosenMengajarSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_dosen' => 'id_dosen',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'id_matkul' => 'id_matkul',
        'id_jadwal_kelas_matkul' => 'id_jadwal_kelas_matkul',
        'nama_kelas' => 'nama_kelas',
        'rencana_pertemuan' => 'rencana_pertemuan',
        'realisasi_pertemuan' => 'realisasi_pertemuan',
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