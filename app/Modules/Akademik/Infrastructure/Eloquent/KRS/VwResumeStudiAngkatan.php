<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\KRS;

use Illuminate\Database\Eloquent\Model;

final class VwResumeStudiAngkatan extends Model
{
    protected $table = 'vw_resume_studi_angkatan';

    protected $primaryKey = 'id_prodi';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'id_prodi' => 'integer',
        'id_periode_masuk' => 'integer',
        'tahun_angkatan' => 'integer',
        'id_prodi_kelas' => 'integer',
        'jumlah_mahasiswa' => 'integer',
        'jumlah_aktif' => 'integer',
        'jumlah_nonaktif' => 'integer',
        'jumlah_lulus' => 'integer',
        'jumlah_keluar' => 'integer',
        'persentase_aktif' => 'float',
        'persentase_nonaktif' => 'float',
        'persentase_lulus' => 'float',
        'persentase_keluar' => 'float',
    ];
}
