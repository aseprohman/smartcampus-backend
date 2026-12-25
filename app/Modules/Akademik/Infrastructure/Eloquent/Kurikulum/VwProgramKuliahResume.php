<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Model;

final class VwProgramKuliahResume extends Model
{
    protected $table = 'vw_program_kuliah_resume';
    protected $guarded = [];

    protected $casts = [
        'id' => 'integer',
        'angkatan' => 'integer',
        'is_active' => 'boolean',
        'jumlah_mahasiswa' => 'integer',
        'jumlah_rombel' => 'integer',
        'matkul_no_pengampu' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}