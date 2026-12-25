<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Jadwal;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Master\Infrastructure\Eloquent\MHari;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdiKelas;
use App\Modules\Sarpras\Infrastructure\Eloquent\Master\MRuangan;

class CpJadwalConfigTime extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'cp_jadwal_config_time';

    protected $fillable = ['id_prodi', 'id_prodi_kelas', 'id_hari', 'start_time', 'end_time', 'is_unlisted', 'id_ruangan'];

    protected $hidden = [];
    protected $appends = [
        'label',
    ];

    public function getLabelAttribute()
    {
        return !empty($this->start_time) ? $this->start_time . ' s/d ' . $this->end_time : "";
    }

    protected function casts(): array
    {
        return [
            'is_unlisted' => 'boolean',
        ];
    }

    public function hari(): BelongsTo
    {
        return $this->belongsTo(MHari::class, 'id_hari', 'id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(MProdi::class, 'id_prodi', 'id');
    }

    public function prodiKelas(): BelongsTo
    {
        return $this->belongsTo(MProdiKelas::class, 'id_prodi_kelas', 'id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(MRuangan::class, 'id_ruangan', 'id');
    }
}
