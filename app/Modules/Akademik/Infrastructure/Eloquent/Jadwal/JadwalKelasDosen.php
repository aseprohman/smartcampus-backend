<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Jadwal;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;

class JadwalKelasDosen extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'jadwal_kelas_dosen';

    protected $fillable = ['id_jadwal_kelas_matkul', 'id_dosen', 'is_primary', 'is_upload', 'id_aktivitas_mengajar'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'is_upload' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function jadwalKelasMatkul(): BelongsTo
    {
        return $this->belongsTo(JadwalKelasMatkul::class, 'id_jadwal_kelas_matkul', 'id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(DosenStaff::class, 'id_dosen', 'id');
    }
}