<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MJenisAktivitas extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'm_jenis_aktivitas';

    protected $fillable = ['jenis_aktivitas', 'kampus_merdeka', 'id_feeder', 'is_mbkm'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'kampus_merdeka' => 'boolean',
            'is_mbkm' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function mahasiswaAktivitas(): HasMany
    {
        return $this->hasMany(MahasiswaAktivitas::class, 'id_jenis_aktivitas');
    }
}
