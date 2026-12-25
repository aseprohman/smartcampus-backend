<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ObeCpl extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'obe_cpl';

    protected $fillable = ['id_kurikulum', 'kode', 'id_obe_kategori', 'deskripsi', 'level_kkni', 'taksonomi', 'urutan', 'is_active'];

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

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(MKurikulum::class, 'id_kurikulum', 'id');
    }

    public function obeKategori(): BelongsTo
    {
        return $this->belongsTo(ObeKategori::class, 'id_obe_kategori', 'id');
    }

    public function obeProfilLulusanCpl(): HasMany
    {
        return $this->hasMany(ObeProfilLulusanCpl::class, 'id_obe_cpl');
    }
}