<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Penilaian;

use Illuminate\Database\Eloquent\Model;

final class VwSummaryKelasPenilaian extends Model
{
    protected $table = 'vw_summary_kelas_penilaian';

    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'id_jadwal_kelas_matkul' => 'integer',
        'id_program_kuliah' => 'integer',
        'id_prodi' => 'integer',
        'id_prodi_kelas' => 'integer',
        'id_tahun_akademik' => 'integer',
        'semester' => 'integer',
        'id_matkul' => 'integer',
        'sks' => 'integer',
        'id_hari' => 'integer',
        'id_ruangan' => 'integer',
        'jumlah_mahasiswa' => 'integer',
        'jumlah_sudah_dinilai' => 'integer',
        'jumlah_belum_dinilai' => 'integer',
        'persentase_sudah_dinilai' => 'float',
        'semua_sudah_dinilai' => 'boolean',
    ];
}