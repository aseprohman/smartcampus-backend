<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\KRS;

use Illuminate\Database\Eloquent\Model;

final class VwResumeKrsSemester extends Model
{
    protected $table = 'vw_resume_krs_semester';

    protected $primaryKey = 'id_krs_mahasiswa';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'id_krs_mahasiswa' => 'integer',
        'id_mahasiswa' => 'integer',
        'id_prodi' => 'integer',
        'id_prodi_kelas' => 'integer',
        'id_tahun_akademik' => 'integer',
        'is_approve_krs' => 'boolean',
        'tgl_approve' => 'datetime',
        'jumlah_mk_diajukan' => 'integer',
        'jumlah_mk_approve' => 'integer',
        'jumlah_mk_draft' => 'integer',
        'jumlah_mk_reject' => 'integer',
        'jumlah_sks_diajukan' => 'integer',
        'jumlah_sks_approve' => 'integer',
        'jumlah_sks_draft' => 'integer',
        'jumlah_sks_reject' => 'integer',
        'persentase_mk_approve' => 'float',
        'persentase_sks_approve' => 'float',
        'krs_created_at' => 'datetime',
        'krs_updated_at' => 'datetime',
    ];
}
