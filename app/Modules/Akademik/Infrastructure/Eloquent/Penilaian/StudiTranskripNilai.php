<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Penilaian;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;

class StudiTranskripNilai extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'studi_transkrip_nilai';

    protected $fillable = ['id_matkul', 'bobot', 'grade', 'is_lulus', 'semester', 'id_studi_transkrip', 'nilai', 'sks', 'id_konversi_aktivitas', 'id_nilai_transfer', 'id_jadwal_kelas_matkul', 'id_mahasiswa'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_lulus' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function matkul(): BelongsTo
    {
        return $this->belongsTo(MMatkul::class, 'id_matkul', 'id');
    }

    public function studiTranskrip(): BelongsTo
    {
        return $this->belongsTo(StudiTranskrip::class, 'id_studi_transkrip', 'id');
    }
}