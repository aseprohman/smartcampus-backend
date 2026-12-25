<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Penilaian;

use Illuminate\Database\Eloquent\Model;

final class VwResumeIpSemester extends Model
{
    protected $table = 'vw_resume_ip_semester';

    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'id_mahasiswa' => 'integer',
        'id_prodi' => 'integer',
        'id_prodi_kelas' => 'integer',
        'id_periode_masuk' => 'integer',
        'tahun_angkatan' => 'integer',
        'id_tahun_akademik' => 'integer',
        'semester_ke' => 'integer',
        'jumlah_matkul' => 'integer',
        'jumlah_sks' => 'integer',
        'total_mutu' => 'float',
        'ip_semester' => 'float',
    ];
}