<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitaSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'is_flagship' => 'is_flagship',
        'is_kelompok' => 'is_kelompok',
        'id_jenis_aktivitas' => 'id_jenis_aktivitas',
        'id_prodi' => 'id_prodi',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'judul' => 'judul',
        'keterangan' => 'keterangan',
        'lokasi' => 'lokasi',
        'sk_tugas' => 'sk_tugas',
        'tanggal_sk_tugas' => 'tanggal_sk_tugas',
        'tanggal_mulai' => 'tanggal_mulai',
        'tanggal_selesai' => 'tanggal_selesai',
        'id_feeder' => 'id_feeder',
        'is_approved' => 'is_approved',
        'is_mbkm' => 'is_mbkm',
        'jenis_anggota' => 'jenis_anggota',
        'is_upload' => 'is_upload',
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
