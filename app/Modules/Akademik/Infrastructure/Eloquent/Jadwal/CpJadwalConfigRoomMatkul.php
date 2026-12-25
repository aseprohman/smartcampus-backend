<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Jadwal;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;
use App\Modules\Sarpras\Infrastructure\Eloquent\Master\MRuangan;

class CpJadwalConfigRoomMatkul extends Model
{
    use InteractsWithIntegerKey;


    protected $table = 'cp_jadwal_config_room_matkul';

    protected $fillable = ['start_time', 'end_time', 'id_ruangan', 'id_matkul'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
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