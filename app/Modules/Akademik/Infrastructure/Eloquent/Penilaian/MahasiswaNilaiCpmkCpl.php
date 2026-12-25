<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Penilaian;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

final class MahasiswaNilaiCpmkCpl extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'mahasiswa_nilai_cpmk_cpl';

    protected $fillable = [
        'id_mahasiswa',
        'id_tahun_akademik',
        'id_matkul',
        'id_obe_cpmk_cpl',
        'id_obe_sub_cpmk',
        'nilai',
        'is_final',
        'info',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
            'is_final' => 'boolean',
            'info' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }
}
