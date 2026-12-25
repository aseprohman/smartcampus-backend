<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Dosen;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;

class DosenMengajar extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'dosen_mengajar';

    protected $fillable = ['id_dosen', 'id_tahun_akademik', 'id_matkul', 'id_jadwal_kelas_matkul', 'nama_kelas', 'rencana_pertemuan', 'realisasi_pertemuan'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(DosenStaff::class, 'id_dosen', 'id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik', 'id');
    }

    public function matkul(): BelongsTo
    {
        return $this->belongsTo(MMatkul::class, 'id_matkul', 'id');
    }
}
