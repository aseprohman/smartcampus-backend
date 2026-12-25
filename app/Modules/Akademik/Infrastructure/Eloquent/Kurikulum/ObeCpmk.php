<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ObeCpmk extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'obe_cpmk';

    protected $fillable = ['id_kurikulum_matkul', 'kode', 'deskripsi', 'indikator', 'bobot_cpl', 'urutan', 'is_active'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function kurikulumMatkul(): BelongsTo
    {
        return $this->belongsTo(MKurikulumMatkul::class, 'id_kurikulum_matkul', 'id');
    }

    public function obeCpmkCpl(): HasMany
    {
        return $this->hasMany(ObeCpmkCpl::class, 'id_obe_cpmk');
    }
}
