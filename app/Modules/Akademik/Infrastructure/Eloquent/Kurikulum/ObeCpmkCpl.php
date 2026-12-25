<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ObeCpmkCpl extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'obe_cpmk_cpl';

    protected $fillable = ['id_obe_cpmk', 'id_obe_cpl', 'bobot_kontribusi'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function obeCpl(): BelongsTo
    {
        return $this->belongsTo(ObeCpl::class, 'id_obe_cpl', 'id');
    }

    public function obeCpmk(): BelongsTo
    {
        return $this->belongsTo(ObeCpmk::class, 'id_obe_cpmk', 'id');
    }

    public function obeSubCpmk(): HasMany
    {
        return $this->hasMany(ObeSubCpmk::class, 'id_obe_cpmk_cpl');
    }
}
