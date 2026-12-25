<?php

namespace App\Modules\Akademik\Domain\Support\Dosen;

final class DosenPenelitianSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_dosen' => 'id_dosen',
        'id_feeder' => 'id_feeder',
        'judul_penelitian' => 'judul_penelitian',
        'id_kelompok_bidang' => 'id_kelompok_bidang',
        'kode_kelompok_bidang' => 'kode_kelompok_bidang',
        'nama_kelompok_bidang' => 'nama_kelompok_bidang',
        'id_lembaga_iptek' => 'id_lembaga_iptek',
        'nama_lembaga_iptek' => 'nama_lembaga_iptek',
        'tahun_kegiatan' => 'tahun_kegiatan',
        'id_media_publikasi' => 'id_media_publikasi',
        'is_ketua' => 'is_ketua',
        'is_mandiri' => 'is_mandiri',
        'tahun_publikasi' => 'tahun_publikasi',
        'bulan_publikasi' => 'bulan_publikasi',
        'biaya' => 'biaya',
        'id_file' => 'id_file',
        'id_jenis_pembiayaan' => 'id_jenis_pembiayaan',
        'is_verified' => 'is_verified',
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