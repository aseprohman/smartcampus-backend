<?php

namespace App\Modules\Akademik\Domain\Support\KRS;

final class KrsMahasiswaSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_prodi' => 'id_prodi',
        'id_mahasiswa' => 'id_mahasiswa',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'is_approve' => 'is_approve',
        'is_mbkm' => 'is_mbkm',
        'keterangan' => 'keterangan',
        'tgl_approve' => 'tgl_approve',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
        'status' => 'status',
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