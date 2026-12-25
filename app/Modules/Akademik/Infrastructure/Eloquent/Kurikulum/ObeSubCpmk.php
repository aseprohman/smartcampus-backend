<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ObeSubCpmk extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'obe_sub_cpmk';

    protected $fillable = ['id_obe_cpmk_cpl', 'kode', 'deskripsi', 'indikator', 'bobot_cpmk', 'is_active'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'bobot_cpmk' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function obeCpmkCpl(): BelongsTo
    {
        return $this->belongsTo(ObeCpmkCpl::class, 'id_obe_cpmk_cpl', 'id');
    }
}
