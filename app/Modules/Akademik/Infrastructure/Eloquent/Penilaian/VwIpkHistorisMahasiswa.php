<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Penilaian;

use Illuminate\Database\Eloquent\Model;

final class VwIpkHistorisMahasiswa extends Model
{
    protected $table = 'vw_ipk_historis_mahasiswa';

    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'id_tahun_akademik' => 'integer',
        'id_prodi' => 'integer',
        'id_periode_masuk' => 'integer',
        'tahun_angkatan' => 'integer',
        'id_mahasiswa' => 'integer',
        'jumlah_matkul_ipk' => 'integer',
        'jumlah_sks_ipk' => 'integer',
        'ipk' => 'float',
    ];
}