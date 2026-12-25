<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class VwSummaryKelasPenilaianSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_jadwal_kelas_matkul' => [
            'target' => 'id_jadwal_kelas_matkul',
            'mode' => 'exact',
        ],
        'id_program_kuliah' => [
            'target' => 'id_program_kuliah',
            'mode' => 'exact',
        ],
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'kode_prodi' => [
            'target' => 'kode_prodi',
            'mode' => 'text',
        ],
        'prodi' => [
            'target' => 'prodi',
            'mode' => 'text',
        ],
        'id_prodi_kelas' => [
            'target' => 'id_prodi_kelas',
            'mode' => 'exact',
        ],
        'prodi_kelas' => [
            'target' => 'prodi_kelas',
            'mode' => 'text',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'tahun_akademik' => [
            'target' => 'tahun_akademik',
            'mode' => 'text',
        ],
        'semester' => [
            'target' => 'semester',
            'mode' => 'exact',
        ],
        'id_matkul' => [
            'target' => 'id_matkul',
            'mode' => 'exact',
        ],
        'kode_matkul' => [
            'target' => 'kode_matkul',
            'mode' => 'text',
        ],
        'nama_matkul' => [
            'target' => 'nama_matkul',
            'mode' => 'text',
        ],
        'kelas' => [
            'target' => 'kelas',
            'mode' => 'text',
        ],
        'sks' => [
            'target' => 'sks',
            'mode' => 'exact',
        ],
        'id_hari' => [
            'target' => 'id_hari',
            'mode' => 'exact',
        ],
        'hari' => [
            'target' => 'hari',
            'mode' => 'text',
        ],
        'jam_start' => [
            'target' => 'jam_start',
            'mode' => 'exact',
        ],
        'jam_end' => [
            'target' => 'jam_end',
            'mode' => 'exact',
        ],
        'id_ruangan' => [
            'target' => 'id_ruangan',
            'mode' => 'exact',
        ],
        'kode_ruangan' => [
            'target' => 'kode_ruangan',
            'mode' => 'text',
        ],
        'nama_ruangan' => [
            'target' => 'nama_ruangan',
            'mode' => 'text',
        ],
        'jumlah_mahasiswa' => [
            'target' => 'jumlah_mahasiswa',
            'mode' => 'exact',
        ],
        'jumlah_sudah_dinilai' => [
            'target' => 'jumlah_sudah_dinilai',
            'mode' => 'exact',
        ],
        'jumlah_belum_dinilai' => [
            'target' => 'jumlah_belum_dinilai',
            'mode' => 'exact',
        ],
        'persentase_sudah_dinilai' => [
            'target' => 'persentase_sudah_dinilai',
            'mode' => 'exact',
        ],
        'semua_sudah_dinilai' => [
            'target' => 'semua_sudah_dinilai',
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