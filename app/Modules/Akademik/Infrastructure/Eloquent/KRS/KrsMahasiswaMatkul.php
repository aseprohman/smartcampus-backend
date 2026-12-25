<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\KRS;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use App\Modules\LMS\Infrastructure\Eloquent\Learning\LmsCourseMember;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;

class KrsMahasiswaMatkul extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'krs_mahasiswa_matkul';

    protected $fillable = ['id_krs_mahasiswa', 'id_matkul', 'sks', 'id_jadwal_kelas_matkul', 'is_upload', 'is_approve', 'notes', 'is_mbkm', 'status'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_upload' => 'boolean',
            'is_approve' => 'boolean',
            'is_mbkm' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function krsMahasiswa(): BelongsTo
    {
        return $this->belongsTo(KrsMahasiswa::class, 'id_krs_mahasiswa', 'id');
    }

    public function matkul(): BelongsTo
    {
        return $this->belongsTo(MMatkul::class, 'id_matkul', 'id');
    }

    public function jadwalKelasMatkul(): BelongsTo
    {
        return $this->belongsTo(JadwalKelasMatkul::class, 'id_jadwal_kelas_matkul', 'id');
    }

    public function lmsCourseMember(): HasMany
    {
        return $this->hasMany(LmsCourseMember::class, 'id_krs_mahasiswa_matkul');
    }

    public function mahasiswaNilaiMatkul(): HasMany
    {
        return $this->hasMany(MahasiswaNilaiMatkul::class, 'id_krs_mahasiswa_matkul');
    }
}