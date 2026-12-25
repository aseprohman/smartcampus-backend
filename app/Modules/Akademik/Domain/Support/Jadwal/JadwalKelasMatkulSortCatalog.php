<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class JadwalKelasMatkulSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_program_kuliah' => 'id_program_kuliah',
        'id_prodi' => 'id_prodi',
        'id_prodi_kelas' => 'id_prodi_kelas',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'id_matkul' => 'id_matkul',
        'kelas' => 'kelas',
        'id_hari' => 'id_hari',
        'id_ruangan' => 'id_ruangan',
        'sks' => 'sks',
        'jam_start' => 'jam_start',
        'jam_end' => 'jam_end',
        'tgl_mulai' => 'tgl_mulai',
        'jml_pertemuan' => 'jml_pertemuan',
        'jml_pengajar' => 'jml_pengajar',
        'codegen' => 'codegen',
        'is_final' => 'is_final',
        'is_dateplan' => 'is_dateplan',
        'css_class' => 'css_class',
        'id_dosen' => 'id_dosen',
        'id_feeder' => 'id_feeder',
        'is_validasi' => 'is_validasi',
        'is_online' => 'is_online',
        'tgl_akhir' => 'tgl_akhir',
        'tgl_tutup' => 'tgl_tutup',
        'kapasitas' => 'kapasitas',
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