<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Model;

final class VwKurikulumSummarySemester extends Model
{
    protected $table = 'vw_kurikulum_summary_semester';

    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'id_kurikulum' => 'integer',
        'id_prodi' => 'integer',
        'semester' => 'integer',
        'jumlah_matkul' => 'integer',
        'total_sks' => 'integer',
        'total_sks_teori' => 'integer',
        'total_sks_praktikum' => 'integer',
        'total_sks_praktikum_lapangan' => 'integer',
        'total_sks_simulasi' => 'integer',
    ];
}