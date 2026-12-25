<?php

// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Infrastructure\Eloquent\Perwalian;

use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class VwDosenWaliInformasi extends Model
{
    protected $table = 'vw_dosen_wali_informasi';

    protected $primaryKey = 'id';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'id' => 'integer',
        'id_dosen' => 'integer',
        'tgl_lahir' => 'date',
        'id_photo' => 'integer',
        'jumlah_perwalian' => 'integer',
        'jumlah_program_studi' => 'integer',
        'program_studi' => 'array',
    ];

    public function photo(): BelongsTo
    {
        return $this->belongsTo(File::class, 'id_photo', 'id');
    }
}
