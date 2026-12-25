<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class VwSummaryKelasPenilaianSortCatalog
{
    private const SORTABLE_MAP = [
        'id_jadwal_kelas_matkul' => 'id_jadwal_kelas_matkul',
        'id_program_kuliah' => 'id_program_kuliah',
        'id_prodi' => 'id_prodi',
        'kode_prodi' => 'kode_prodi',
        'prodi' => 'prodi',
        'id_prodi_kelas' => 'id_prodi_kelas',
        'prodi_kelas' => 'prodi_kelas',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'tahun_akademik' => 'tahun_akademik',
        'semester' => 'semester',
        'id_matkul' => 'id_matkul',
        'kode_matkul' => 'kode_matkul',
        'nama_matkul' => 'nama_matkul',
        'kelas' => 'kelas',
        'sks' => 'sks',
        'id_hari' => 'id_hari',
        'hari' => 'hari',
        'jam_start' => 'jam_start',
        'jam_end' => 'jam_end',
        'id_ruangan' => 'id_ruangan',
        'kode_ruangan' => 'kode_ruangan',
        'nama_ruangan' => 'nama_ruangan',
        'jumlah_mahasiswa' => 'jumlah_mahasiswa',
        'jumlah_sudah_dinilai' => 'jumlah_sudah_dinilai',
        'jumlah_belum_dinilai' => 'jumlah_belum_dinilai',
        'persentase_sudah_dinilai' => 'persentase_sudah_dinilai',
        'semua_sudah_dinilai' => 'semua_sudah_dinilai',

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