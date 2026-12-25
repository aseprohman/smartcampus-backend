<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\KRS;

use Illuminate\Database\Eloquent\Model;

final class VwKontrakStudi extends Model
{
    protected $table = 'vw_kontrak_studi';

    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'id_mahasiswa' => 'integer',
        'id_prodi' => 'integer',
        'id_prodi_kelas' => 'integer',
        'id_periode_masuk' => 'integer',
        'id_krs_mahasiswa' => 'integer',
        'id_tahun_akademik' => 'integer',
        'boleh_krs' => 'boolean',
        'eligibility_krs' => 'boolean',
        'id_status_mahasiswa' => 'integer',
        'is_approve' => 'boolean',
        'is_mbkm' => 'boolean',
        'tgl_approve' => 'datetime',
    ];
}
