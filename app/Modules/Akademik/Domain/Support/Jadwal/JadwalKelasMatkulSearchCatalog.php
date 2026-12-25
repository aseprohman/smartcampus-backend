<?php

namespace App\Modules\Akademik\Domain\Support\Jadwal;

final class JadwalKelasMatkulSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_program_kuliah' => [
            'target' => 'id_program_kuliah',
            'mode' => 'exact',
        ],
        'id_prodi' => [
            'target' => 'id_prodi',
            'mode' => 'exact',
        ],
        'id_prodi_kelas' => [
            'target' => 'id_prodi_kelas',
            'mode' => 'exact',
        ],
        'id_tahun_akademik' => [
            'target' => 'id_tahun_akademik',
            'mode' => 'exact',
        ],
        'id_matkul' => [
            'target' => 'id_matkul',
            'mode' => 'exact',
        ],
        'kelas' => [
            'target' => 'kelas',
            'mode' => 'text',
        ],
        'id_hari' => [
            'target' => 'id_hari',
            'mode' => 'exact',
        ],
        'id_ruangan' => [
            'target' => 'id_ruangan',
            'mode' => 'exact',
        ],
        'sks' => [
            'target' => 'sks',
            'mode' => 'exact',
        ],
        'jam_start' => [
            'target' => 'jam_start',
            'mode' => 'exact',
        ],
        'jam_end' => [
            'target' => 'jam_end',
            'mode' => 'exact',
        ],
        'tgl_mulai' => [
            'target' => 'tgl_mulai',
            'mode' => 'exact',
        ],
        'jml_pertemuan' => [
            'target' => 'jml_pertemuan',
            'mode' => 'exact',
        ],
        'jml_pengajar' => [
            'target' => 'jml_pengajar',
            'mode' => 'exact',
        ],
        'codegen' => [
            'target' => 'codegen',
            'mode' => 'text',
        ],
        'is_final' => [
            'target' => 'is_final',
            'mode' => 'exact',
        ],
        'is_dateplan' => [
            'target' => 'is_dateplan',
            'mode' => 'exact',
        ],
        'css_class' => [
            'target' => 'css_class',
            'mode' => 'text',
        ],
        'id_dosen' => [
            'target' => 'id_dosen',
            'mode' => 'text',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
            'mode' => 'text',
        ],
        'is_validasi' => [
            'target' => 'is_validasi',
            'mode' => 'exact',
        ],
        'is_online' => [
            'target' => 'is_online',
            'mode' => 'exact',
        ],
        'tgl_akhir' => [
            'target' => 'tgl_akhir',
            'mode' => 'exact',
        ],
        'tgl_tutup' => [
            'target' => 'tgl_tutup',
            'mode' => 'exact',
        ],
        'kapasitas' => [
            'target' => 'kapasitas',
            'mode' => 'exact',
        ],
        'kode_mk' => [
            'target' => 'matkul.kode',
            'mode' => 'text',
        ],
        'nama_mk' => [
            'target' => 'matkul.nama_matkul_ind',
            'mode' => 'text',
        ],
        'dosen' => [
            'target' => 'jadwalKelasDosen.dosen.hrBiodata.nama_lengkap',
            'mode' => 'text',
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
