<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MahasiswaAktivitasPersonel extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'mahasiswa_aktivitas_personel';

    protected $fillable = ['id_mahasiswa_aktivitas', 'id_mahasiswa', 'jenis_peran', 'id_feeder', 'nama_jenis_peran', 'id_anggota', 'is_upload'];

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

    public function mahasiswaAktivitas(): BelongsTo
    {
        return $this->belongsTo(MahasiswaAktivitas::class, 'id_mahasiswa_aktivitas', 'id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mahasiswa', 'id');
    }

    public function logbook(): HasMany
    {
        return $this->hasMany(MahasiswaAktivitasLogbook::class, 'id_mahasiswa_aktivitas_personel');
    }
}
