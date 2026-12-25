<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ObeRpsPertemuan extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'obe_rps_pertemuan';

    protected $fillable = ['id_obe_rps', 'minggu_ke', 'materi', 'metode', 'aktivitas', 'estimasi_waktu', 'is_assesment', 'id_obe_metode_assesment', 'is_group_based', 'is_rubric_based'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_assesment' => 'boolean',
            'is_group_based' => 'boolean',
            'is_rubric_based' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function obeMetodeAssesment(): BelongsTo
    {
        return $this->belongsTo(ObeMetodeAssesment::class, 'id_obe_metode_assesment', 'id');
    }

    public function obeRps(): BelongsTo
    {
        return $this->belongsTo(ObeRps::class, 'id_obe_rps', 'id');
    }

    public function obeRpsPertemuanCpmk(): HasMany
    {
        return $this->hasMany(ObeRpsPertemuanCpmk::class, 'id_obe_rps_pertemuan');
    }

}