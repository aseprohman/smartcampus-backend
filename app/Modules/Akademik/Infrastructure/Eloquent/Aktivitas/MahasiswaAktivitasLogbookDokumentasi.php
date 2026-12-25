<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;

class MahasiswaAktivitasLogbookDokumentasi extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'mahasiswa_aktivitas_logbook_dokumentasi';

    protected $fillable = ['id_mahasiswa_aktivitas_logbook', 'id_file'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class, 'id_file', 'id');
    }

    public function mahasiswaAktivitasLogbook(): BelongsTo
    {
        return $this->belongsTo(MahasiswaAktivitasLogbook::class, 'id_mahasiswa_aktivitas_logbook', 'id');
    }
}