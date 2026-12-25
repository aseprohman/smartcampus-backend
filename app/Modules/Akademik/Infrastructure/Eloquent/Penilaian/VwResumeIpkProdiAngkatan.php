<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Penilaian;

use Illuminate\Database\Eloquent\Model;

final class VwResumeIpkProdiAngkatan extends Model
{
    protected $table = 'vw_resume_ipk_prodi_angkatan';

    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'id_tahun_akademik' => 'integer',
        'id_prodi' => 'integer',
        'id_periode_masuk' => 'integer',
        'tahun_angkatan' => 'integer',
        'jumlah_mahasiswa' => 'integer',
        'ipk_tertinggi' => 'float',
        'mahasiswa_ipk_tertinggi' => 'array',
        'ipk_terendah' => 'float',
        'mahasiswa_ipk_terendah' => 'array',
    ];
}