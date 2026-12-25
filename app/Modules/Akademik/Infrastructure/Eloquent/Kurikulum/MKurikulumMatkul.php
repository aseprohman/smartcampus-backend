<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class MKurikulumMatkul extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'm_kurikulum_matkul';

    protected $fillable = ['id_kurikulum', 'id_matkul', 'semester', 'info', 'is_upload'];

    protected $hidden = [];

    protected $appends = [
        'label',
    ];

    public function scopeWithPengajar(Builder $query): Builder
    {
        $pengajarQuery = DB::table('dosen_matkul')
            ->selectRaw("COALESCE(string_agg(DISTINCT hr_biodata.nama_lengkap, ', ' ORDER BY hr_biodata.nama_lengkap), '')")
            ->join('dosen_staff', 'dosen_staff.id', '=', 'dosen_matkul.id_dosen')
            ->join('hr_biodata', 'hr_biodata.id', '=', 'dosen_staff.id_hr_biodata')
            ->whereColumn('dosen_matkul.id_matkul', $this->qualifyColumn('id_matkul'))
            ->whereNull('dosen_staff.deleted_at')
            ->whereNull('hr_biodata.deleted_at')
            ->whereNotNull('hr_biodata.nama_lengkap')
            ->where('hr_biodata.nama_lengkap', '<>', '');

        return $query
            ->select($this->qualifyColumn('*'))
            ->selectSub($pengajarQuery, 'pengajar');
    }

    public function getLabelAttribute(): ?string
    {
        return $this->matkul->kode . ' - ' . $this->matkul->nama_matkul_ind;
    }

    protected function casts(): array
    {
        return [
            'info' => 'array',
            'is_upload' => 'boolean',
            'pengajar' => 'string',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(MKurikulum::class, 'id_kurikulum', 'id');
    }

    public function matkul(): BelongsTo
    {
        return $this->belongsTo(MMatkul::class, 'id_matkul', 'id')->withTrashed();
    }
}
