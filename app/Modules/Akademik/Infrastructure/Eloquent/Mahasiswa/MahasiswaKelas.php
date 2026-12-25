<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\ProgramKuliah;

class MahasiswaKelas extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'mahasiswa_kelas';

    protected $fillable = ['kelas', 'jumlah', 'id_program_kuliah'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function programKuliah(): BelongsTo
    {
        return $this->belongsTo(ProgramKuliah::class, 'id_program_kuliah', 'id');
    }

    public function mahasiswa(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'id_mahasiswa_kelas');
    }
}