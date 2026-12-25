<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObeProfilLulusanCpl extends Model
{
    use InteractsWithIntegerKey;


    protected $table = 'obe_profil_lulusan_cpl';

    protected $fillable = ['id_obe_profil_lulusan', 'id_obe_cpl', 'bobot_kontribusi'];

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

    public function obeProfilLulusan(): BelongsTo
    {
        return $this->belongsTo(ObeProfilLulusan::class, 'id_obe_profil_lulusan', 'id');
    }
}