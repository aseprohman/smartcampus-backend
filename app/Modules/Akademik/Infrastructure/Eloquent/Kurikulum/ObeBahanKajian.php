<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;

class ObeBahanKajian extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'obe_bahan_kajian';

    protected $fillable = ['id_kurikulum', 'nama_bahan_kajian', 'deskripsi', 'kelompok', 'id_file'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class, 'id_file', 'id');
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(MKurikulum::class, 'id_kurikulum', 'id');
    }
}