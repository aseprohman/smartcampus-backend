<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Model;

final class VwMatrixCplProfil extends Model
{
    protected $table = 'vw_matrix_cpl_profil';

    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'id_kurikulum' => 'integer',
        'id_obe_cpl' => 'integer',
        'profil_lulusan' => 'array',
    ];
}