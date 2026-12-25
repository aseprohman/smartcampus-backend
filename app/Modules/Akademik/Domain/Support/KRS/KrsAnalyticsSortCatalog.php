<?php

namespace App\Modules\Akademik\Domain\Support\KRS;

final class KrsAnalyticsSortCatalog
{
    private const SORTABLE_MAP = [
        'id_krs_mahasiswa' => 'id_krs_mahasiswa',
        'id_mahasiswa' => 'id_mahasiswa',
        'id_prodi' => 'id_prodi',
        'id_prodi_kelas' => 'id_prodi_kelas',
        'id_periode_masuk' => 'id_periode_masuk',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'nim' => 'nim',
        'nama' => 'nama',
        'kode_prodi' => 'kode_prodi',
        'prodi' => 'prodi',
        'prodi_kelas' => 'prodi_kelas',
        'angkatan' => 'angkatan',
        'tahun_angkatan' => 'tahun_angkatan',
        'tahun_akademik' => 'tahun_akademik',
        'status_krs' => 'status_krs',
        'tgl_approve' => 'tgl_approve',
        'jumlah_tidak_ikut_krs' => 'jumlah_tidak_ikut_krs',
        'jumlah_mk_diajukan' => 'jumlah_mk_diajukan',
        'jumlah_mk_approve' => 'jumlah_mk_approve',
        'jumlah_mk_draft' => 'jumlah_mk_draft',
        'jumlah_mk_reject' => 'jumlah_mk_reject',
        'jumlah_sks_diajukan' => 'jumlah_sks_diajukan',
        'jumlah_sks_approve' => 'jumlah_sks_approve',
        'jumlah_sks_draft' => 'jumlah_sks_draft',
        'jumlah_sks_reject' => 'jumlah_sks_reject',
        'persentase_mk_approve' => 'persentase_mk_approve',
        'persentase_sks_approve' => 'persentase_sks_approve',
        'krs_created_at' => 'krs_created_at',
        'krs_updated_at' => 'krs_updated_at',
        'jumlah_mahasiswa' => 'jumlah_mahasiswa',
        'jumlah_aktif' => 'jumlah_aktif',
        'jumlah_nonaktif' => 'jumlah_nonaktif',
        'jumlah_lulus' => 'jumlah_lulus',
        'jumlah_keluar' => 'jumlah_keluar',
        'persentase_aktif' => 'persentase_aktif',
        'persentase_nonaktif' => 'persentase_nonaktif',
        'persentase_lulus' => 'persentase_lulus',
        'persentase_keluar' => 'persentase_keluar',
    ];

    /** @return array<string, string> */
    public static function sortableMap(): array
    {
        return self::SORTABLE_MAP;
    }

    /** @return list<string> */
    public static function sortableKeys(): array
    {
        return array_keys(self::SORTABLE_MAP);
    }
}
