<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Model;

final class VwSummaryProfilLulusan extends Model
{
    protected $table = 'vw_summary_profil_lulusan';

    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'id_obe_profil_lulusan' => 'integer',
        'id_kurikulum' => 'integer',
        'is_active' => 'boolean',
        'jumlah_cpl' => 'integer',
        'jumlah_mata_kuliah' => 'integer',
        'jumlah_sks' => 'integer',
        'jumlah_cpmk' => 'integer',
        'jumlah_sub_cpmk' => 'integer',
    ];
}