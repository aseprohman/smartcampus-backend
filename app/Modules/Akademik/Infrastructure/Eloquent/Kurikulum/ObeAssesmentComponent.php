<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObeAssesmentComponent extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'obe_assesment_component';

    protected $fillable = ['id_obe_rps', 'id_obe_metode_assesment', 'bobot_nilai_akhir', 'skor_maksimal', 'is_rubric_based', 'is_group_task'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_rubric_based' => 'boolean',
            'is_group_task' => 'boolean',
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
}