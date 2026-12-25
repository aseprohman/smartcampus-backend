<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObeRpsPertemuanCpmk extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'obe_rps_pertemuan_cpmk';

    protected $fillable = ['id_obe_rps_pertemuan', 'id_obe_cpmk_cpl', 'id_obe_sub_cpmk'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function obeCpmkCpl(): BelongsTo
    {
        return $this->belongsTo(ObeCpmkCpl::class, 'id_obe_cpmk_cpl', 'id');
    }

    public function obeRpsPertemuan(): BelongsTo
    {
        return $this->belongsTo(ObeRpsPertemuan::class, 'id_obe_rps_pertemuan', 'id');
    }

    public function obeSubCpmk(): BelongsTo
    {
        return $this->belongsTo(ObeSubCpmk::class, 'id_obe_sub_cpmk', 'id');
    }
}