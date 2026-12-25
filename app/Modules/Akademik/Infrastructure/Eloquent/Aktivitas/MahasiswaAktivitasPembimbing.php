<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MahasiswaAktivitasPembimbing extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'mahasiswa_aktivitas_pembimbing';

    protected $fillable = ['id_mahasiswa_aktivitas', 'id_pembimbing', 'pembimbing_ke', 'id_kategori_kegiatan', 'is_upload', 'id_feeder'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_upload' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function pembimbing(): BelongsTo
    {
        return $this->belongsTo(DosenStaff::class, 'id_pembimbing', 'id');
    }

    public function mahasiswaAktivitas(): BelongsTo
    {
        return $this->belongsTo(MahasiswaAktivitas::class, 'id_mahasiswa_aktivitas', 'id');
    }

    public function kategoriKegiatan(): BelongsTo
    {
        return $this->belongsTo(MJenisAktivitas::class, 'id_kategori_kegiatan', 'id');
    }
}
