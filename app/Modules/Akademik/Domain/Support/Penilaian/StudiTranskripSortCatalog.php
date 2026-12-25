<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class StudiTranskripSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_mahasiswa' => 'id_mahasiswa',
        'id_prodi_mahasiswa' => 'mahasiswa.id_prodi',
        'mahasiswa' => 'mahasiswa.nim',
        'nomor_ijasah' => 'nomor_ijasah',
        'nomor_transkrip' => 'nomor_transkrip',
        'tgl_lulus' => 'tgl_lulus',
        'total_sks' => 'total_sks',
        'ipk' => 'ipk',
        'judul_ind' => 'judul_ind',
        'judul_en' => 'judul_en',
        'kota' => 'kota',
        'tanggal' => 'tanggal',
        'ketua_baak' => 'ketua_baak',
        'nidn_baak' => 'nidn_baak',
        'is_final' => 'is_final',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
        'jalur' => 'jalur',
        'bimbingan_awal' => 'bimbingan_awal',
        'bimbingan_akhir' => 'bimbingan_akhir',
        'keterangan' => 'keterangan',
        'skhun' => 'skhun',
        'no_peserta_ujian' => 'no_peserta_ujian',
        'sert_prof' => 'sert_prof',
        'a_pindah_mhs_asing' => 'a_pindah_mhs_asing',
        'id_pt_asal' => 'id_pt_asal',
        'id_prodi_asal' => 'id_prodi_asal',
        'bidang_mayor' => 'bidang_mayor',
        'bidang_minor' => 'bidang_minor',
        'no_sertifikat_profesi' => 'no_sertifikat_profesi',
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
