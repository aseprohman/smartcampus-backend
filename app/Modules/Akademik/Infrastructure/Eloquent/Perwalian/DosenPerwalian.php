<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Perwalian;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;

class DosenPerwalian extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'dosen_perwalian';

    protected $fillable = ['id_mahasiswa', 'id_dosen', 'id_tahun_akademik'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(DosenStaff::class, 'id_dosen', 'id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik', 'id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mahasiswa', 'id');
    }
}