<?php

namespace App\Modules\Akademik\Domain\Support\Aktivitas;

final class MahasiswaAktivitaSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'is_flagship' => [
            'target' => 'is_flagship',
            'mode' => 'exact',
        ],
        'is_kelompok' => [
            'target' => 'is_kelompok',
            'mode' => 'exact',
        ],
        'id_jenis_aktivitas' => [
            'target' => 'id_jenis_aktivitas',
            'mode' => 'exact',
        ],
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'judul' => [
            'target' => 'judul',
            'mode' => 'text',
        ],
        'keterangan' => [
            'target' => 'keterangan',
            'mode' => 'text',
        ],
        'lokasi' => [
            'target' => 'lokasi',
            'mode' => 'text',
        ],
        'sk_tugas' => [
            'target' => 'sk_tugas',
            'mode' => 'text',
        ],
        'tanggal_sk_tugas' => [
            'target' => 'tanggal_sk_tugas',
            'mode' => 'exact',
        ],
        'tanggal_mulai' => [
            'target' => 'tanggal_mulai',
            'mode' => 'exact',
        ],
        'tanggal_selesai' => [
            'target' => 'tanggal_selesai',
            'mode' => 'exact',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
            'mode' => 'text',
        ],
        'is_approved' => [
            'target' => 'is_approved',
            'mode' => 'exact',
        ],
        'datas' => [
            'target' => 'datas',
            'mode' => 'exact',
        ],
        'is_mbkm' => [
            'target' => 'is_mbkm',
            'mode' => 'exact',
        ],
        'jenis_anggota' => [
            'target' => 'jenis_anggota',
            'mode' => 'text',
        ],
        'is_upload' => [
            'target' => 'is_upload',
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
