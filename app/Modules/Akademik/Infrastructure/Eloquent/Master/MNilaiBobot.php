<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Master;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MNilaiBobot extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'm_nilai_bobot';

    protected $fillable = ['nilai_min', 'nilai_max', 'bobot', 'grade', 'predikat_ind', 'predikat_eng', 'is_lulus', 'tgl_mulai', 'tgl_akhir', 'id_prodi', 'id_feeder', 'is_upload'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_lulus' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
            'tgl_mulai' => 'date',
            'tgl_akhir' => 'date',
            'is_upload' => 'boolean',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(MProdi::class, 'id_prodi', 'id');
    }
}
