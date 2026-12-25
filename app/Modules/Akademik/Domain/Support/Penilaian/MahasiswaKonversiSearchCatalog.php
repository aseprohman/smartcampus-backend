<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class MahasiswaKonversiSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa' => [
            'target' => 'id_mahasiswa',
            'mode' => 'exact',
        ],
        'is_valid' => [
            'target' => 'is_valid',
            'mode' => 'exact',
        ],
        'id_pt_asal' => [
            'target' => 'id_pt_asal',
            'mode' => 'exact',
        ],
        'id_prodi_all' => [
            'target' => 'id_prodi_all',
            'mode' => 'exact',
        ],
        'datas' => [
            'target' => 'datas',
            'mode' => 'exact',
        ],
        'notes' => [
            'target' => 'notes',
            'mode' => 'text',
        ],
        'id_mahasiswa_aktivitas' => [
            'target' => 'id_mahasiswa_aktivitas',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'nim' => [
            'target' => 'mahasiswa.nim',
            'mode' => 'text',
        ],
        'nama' => [
            'target' => 'mahasiswa.hrBiodata.nama_lengkap',
            'mode' => 'text',
        ],
        'id_prodi' => [
            'target' => 'mahasiswa.id_prodi',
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
