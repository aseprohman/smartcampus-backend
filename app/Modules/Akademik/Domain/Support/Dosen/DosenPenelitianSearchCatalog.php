<?php

namespace App\Modules\Akademik\Domain\Support\Dosen;

final class DosenPenelitianSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_dosen' => [
            'target' => 'id_dosen',
            'mode' => 'exact',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
            'mode' => 'text',
        ],
        'judul_penelitian' => [
            'target' => 'judul_penelitian',
            'mode' => 'text',
        ],
        'id_kelompok_bidang' => [
            'target' => 'id_kelompok_bidang',
            'mode' => 'text',
        ],
        'kode_kelompok_bidang' => [
            'target' => 'kode_kelompok_bidang',
            'mode' => 'text',
        ],
        'nama_kelompok_bidang' => [
            'target' => 'nama_kelompok_bidang',
            'mode' => 'text',
        ],
        'id_lembaga_iptek' => [
            'target' => 'id_lembaga_iptek',
            'mode' => 'text',
        ],
        'nama_lembaga_iptek' => [
            'target' => 'nama_lembaga_iptek',
            'mode' => 'text',
        ],
        'tahun_kegiatan' => [
            'target' => 'tahun_kegiatan',
            'mode' => 'text',
        ],
        'id_media_publikasi' => [
            'target' => 'id_media_publikasi',
            'mode' => 'exact',
        ],
        'is_ketua' => [
            'target' => 'is_ketua',
            'mode' => 'exact',
        ],
        'is_mandiri' => [
            'target' => 'is_mandiri',
            'mode' => 'exact',
        ],
        'tahun_publikasi' => [
            'target' => 'tahun_publikasi',
            'mode' => 'exact',
        ],
        'bulan_publikasi' => [
            'target' => 'bulan_publikasi',
            'mode' => 'exact',
        ],
        'biaya' => [
            'target' => 'biaya',
            'mode' => 'exact',
        ],
        'id_file' => [
            'target' => 'id_file',
            'mode' => 'exact',
        ],
        'id_jenis_pembiayaan' => [
            'target' => 'id_jenis_pembiayaan',
            'mode' => 'exact',
        ],
        'is_verified' => [
            'target' => 'is_verified',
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