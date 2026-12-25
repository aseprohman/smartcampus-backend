<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\HR\Infrastructure\Eloquent\Profil\DosenStaff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ObeRps extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'obe_rps';

    protected $fillable = ['id_kurikulum_matkul', 'id_tahun_akademik', 'id_dosen_staff_penyusun', 'kode_dokumen', 'versi', 'deskripsi', 'pustaka', 'status', 'id_dosen_staff_approved_by', 'approved_at'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'pustaka' => 'array',
            'approved_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function dosenStaffApprovedBy(): BelongsTo
    {
        return $this->belongsTo(DosenStaff::class, 'id_dosen_staff_approved_by', 'id');
    }

    public function dosenStaffPenyusun(): BelongsTo
    {
        return $this->belongsTo(DosenStaff::class, 'id_dosen_staff_penyusun', 'id');
    }

    public function kurikulumMatkul(): BelongsTo
    {
        return $this->belongsTo(MKurikulumMatkul::class, 'id_kurikulum_matkul', 'id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik', 'id');
    }

    public function obeRpsPertemuan(): HasMany
    {
        return $this->hasMany(ObeRpsPertemuan::class, 'id_obe_rps');
    }
}
