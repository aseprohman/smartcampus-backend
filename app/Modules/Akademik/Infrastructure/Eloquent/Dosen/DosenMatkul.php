<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Dosen;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;

class DosenMatkul extends Model
{
    use InteractsWithIntegerKey;


    protected $table = 'dosen_matkul';

    protected $fillable = ['id_dosen', 'id_matkul'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(DosenStaff::class, 'id_dosen', 'id');
    }

    public function matkul(): BelongsTo
    {
        return $this->belongsTo(MMatkul::class, 'id_matkul', 'id');
    }
}