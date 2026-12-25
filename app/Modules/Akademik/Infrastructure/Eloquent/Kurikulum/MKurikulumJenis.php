<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MKurikulumJenis extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'm_kurikulum_jenis';

    protected $fillable = ['jenis', 'keterangan'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function mMatkul(): HasMany
    {
        return $this->hasMany(MMatkul::class, 'id_kurikulum_jenis');
    }
}
