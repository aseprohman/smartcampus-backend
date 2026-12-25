<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Model;

final class VwKurikulumObe extends Model
{
    protected $table = 'vw_kurikulum_obe';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'id' => 'integer',
        'id_prodi' => 'integer',
        'profil_lulusan' => 'integer',
        'cpl' => 'integer',
        'cpmk' => 'integer',
        'subcpmk' => 'integer',
        'mk' => 'integer',
        'total_sks' => 'integer',
    ];
}
