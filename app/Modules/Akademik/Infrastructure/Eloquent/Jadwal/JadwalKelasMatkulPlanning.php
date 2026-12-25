<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Jadwal;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class JadwalKelasMatkulPlanning extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'jadwal_kelas_matkul_planning';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'is_approved' => 'boolean', 'is_uts' => 'boolean', 'is_uas' => 'boolean'];
    }

    public function jadwalKelasMatkul(): BelongsTo
    {
        return $this->belongsTo(JadwalKelasMatkul::class, 'id_jadwal_kelas_matkul');
    }

    public function realisasi(): HasMany
    {
        return $this->hasMany(JadwalKelasMatkulRealisasi::class, 'id_jadwal_kelas_matkul_planning');
    }
}
