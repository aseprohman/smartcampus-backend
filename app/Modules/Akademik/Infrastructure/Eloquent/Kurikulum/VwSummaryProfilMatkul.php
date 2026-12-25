<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Model;

final class VwSummaryProfilMatkul extends Model
{
    protected $table = 'vw_summary_profil_matkul';

    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'id_profil_lulusan' => 'integer',
        'id_kurikulum' => 'integer',
        'semester' => 'integer',
        'id_kurikulum_matkul' => 'integer',
        'id_matkul' => 'integer',
        'sks' => 'integer',
        'jumlah_cpl' => 'integer',
    ];
}