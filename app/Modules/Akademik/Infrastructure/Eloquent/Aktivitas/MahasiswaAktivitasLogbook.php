<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MahasiswaAktivitasLogbook extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'mahasiswa_aktivitas_logbook';

    protected $fillable = ['id_mahasiswa_aktivitas_personel', 'is_harian', 'tanggal', 'sampai', 'uraian_aktivitas', 'kendala', 'notes', 'is_hadir', 'alasan_absen'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_harian' => 'boolean',
            'tanggal' => 'date',
            'sampai' => 'date',
            'is_hadir' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function mahasiswaAktivitasPersonel(): BelongsTo
    {
        return $this->belongsTo(MahasiswaAktivitasPersonel::class, 'id_mahasiswa_aktivitas_personel', 'id');
    }

    public function dokumentasi(): HasMany
    {
        return $this->hasMany(MahasiswaAktivitasLogbookDokumentasi::class, 'id_mahasiswa_aktivitas_logbook');
    }
}
