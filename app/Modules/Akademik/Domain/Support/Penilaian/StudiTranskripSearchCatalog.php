<?php

namespace App\Modules\Akademik\Domain\Support\Penilaian;

final class StudiTranskripSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa' => [
            'target' => 'id_mahasiswa',
            'mode' => 'exact',
        ],
        'nomor_ijasah' => [
            'target' => 'nomor_ijasah',
            'mode' => 'text',
        ],
        'nomor_transkrip' => [
            'target' => 'nomor_transkrip',
            'mode' => 'text',
        ],
        'tgl_lulus' => [
            'target' => 'tgl_lulus',
            'mode' => 'exact',
        ],
        'total_sks' => [
            'target' => 'total_sks',
            'mode' => 'exact',
        ],
        'ipk' => [
            'target' => 'ipk',
            'mode' => 'exact',
        ],
        'judul_ind' => [
            'target' => 'judul_ind',
            'mode' => 'text',
        ],
        'judul_en' => [
            'target' => 'judul_en',
            'mode' => 'text',
        ],
        'kota' => [
            'target' => 'kota',
            'mode' => 'text',
        ],
        'tanggal' => [
            'target' => 'tanggal',
            'mode' => 'exact',
        ],
        'ketua_baak' => [
            'target' => 'ketua_baak',
            'mode' => 'text',
        ],
        'nidn_baak' => [
            'target' => 'nidn_baak',
            'mode' => 'text',
        ],
        'is_final' => [
            'target' => 'is_final',
            'mode' => 'exact',
        ],
        'jalur' => [
            'target' => 'jalur',
            'mode' => 'exact',
        ],
        'bimbingan_awal' => [
            'target' => 'bimbingan_awal',
            'mode' => 'exact',
        ],
        'bimbingan_akhir' => [
            'target' => 'bimbingan_akhir',
            'mode' => 'exact',
        ],
        'keterangan' => [
            'target' => 'keterangan',
            'mode' => 'text',
        ],
        'skhun' => [
            'target' => 'skhun',
            'mode' => 'text',
        ],
        'no_peserta_ujian' => [
            'target' => 'no_peserta_ujian',
            'mode' => 'text',
        ],
        'sert_prof' => [
            'target' => 'sert_prof',
            'mode' => 'text',
        ],
        'a_pindah_mhs_asing' => [
            'target' => 'a_pindah_mhs_asing',
            'mode' => 'text',
        ],
        'id_pt_asal' => [
            'target' => 'id_pt_asal',
            'mode' => 'exact',
        ],
        'id_prodi_asal' => [
            'target' => 'id_prodi_asal',
            'mode' => 'exact',
        ],
        'bidang_mayor' => [
            'target' => 'bidang_mayor',
            'mode' => 'text',
        ],
        'bidang_minor' => [
            'target' => 'bidang_minor',
            'mode' => 'text',
        ],
        'no_sertifikat_profesi' => [
            'target' => 'no_sertifikat_profesi',
            'mode' => 'text',
        ],
        'id_prodi' => [
            'target' => 'mahasiswa.id_prodi',
            'mode' => 'exact',
        ],
        'id_periode_masuk' => [
            'target' => 'mahasiswa.id_periode_masuk',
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
