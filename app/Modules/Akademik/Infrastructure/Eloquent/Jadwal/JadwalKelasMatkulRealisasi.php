<?php
// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Infrastructure\Eloquent\Jadwal;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;
use App\Modules\Sarpras\Infrastructure\Eloquent\Master\MRuangan;

class JadwalKelasMatkulRealisasi extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'jadwal_kelas_matkul_realisasi';

    protected $fillable = ['id_jadwal_kelas_matkul_planning', 'tanggal', 'id_matkul', 'sks', 'id_ruangan', 'jam_start', 'jam_end', 'id_dosen_pengawas', 'is_uts', 'is_uas', 'is_online', 'webinar', 'id_zoom_meeting'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'is_uts' => 'boolean',
            'is_uas' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
            'is_online' => 'boolean',
        ];
    }

    public function dosenPengawas(): BelongsTo
    {
        return $this->belongsTo(DosenStaff::class, 'id_dosen_pengawas', 'id');
    }

    public function planning(): BelongsTo
    {
        return $this->belongsTo(JadwalKelasMatkulPlanning::class, 'id_jadwal_kelas_matkul_planning');
    }

    public function matkul(): BelongsTo
    {
        return $this->belongsTo(MMatkul::class, 'id_matkul', 'id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(MRuangan::class, 'id_ruangan', 'id');
    }
}
