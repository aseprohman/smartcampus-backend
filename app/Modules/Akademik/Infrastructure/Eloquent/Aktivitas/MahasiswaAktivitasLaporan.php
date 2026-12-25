<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MahasiswaAktivitasLaporan extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'mahasiswa_aktivitas_laporan';

    protected $fillable = ['id_mahasiswa_aktivitas', 'tanggal', 'is_akhir', 'datas', 'id_file_laporan', 'is_approve_mentor', 'is_approve_pembimbing', 'notes'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'is_akhir' => 'boolean',
            'datas' => 'array',
            'is_approve_mentor' => 'boolean',
            'is_approve_pembimbing' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function fileLaporan(): BelongsTo
    {
        return $this->belongsTo(File::class, 'id_file_laporan', 'id');
    }

    public function mahasiswaAktivitas(): BelongsTo
    {
        return $this->belongsTo(MahasiswaAktivitas::class, 'id_mahasiswa_aktivitas', 'id');
    }
}
