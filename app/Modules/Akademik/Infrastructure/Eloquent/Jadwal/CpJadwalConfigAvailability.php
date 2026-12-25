<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Jadwal;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;
use App\Modules\Master\Infrastructure\Eloquent\MHari;

class CpJadwalConfigAvailability extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'cp_jadwal_config_availability';

    protected $fillable = ['id_dosen', 'id_hari', 'start_time', 'end_time', 'is_available'];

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
            'is_available' => 'boolean',
        ];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(DosenStaff::class, 'id_dosen', 'id');
    }

    public function hari(): BelongsTo
    {
        return $this->belongsTo(MHari::class, 'id_hari', 'id');
    }
}
