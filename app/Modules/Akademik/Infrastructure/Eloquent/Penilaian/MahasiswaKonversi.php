<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Penilaian;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MPerguruanTinggi;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MProdiAll;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitas;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;

class MahasiswaKonversi extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;


    protected $table = 'mahasiswa_konversi';

    protected $fillable = ['id_mahasiswa', 'is_valid', 'id_pt_asal', 'id_prodi_all', 'datas', 'notes', 'id_mahasiswa_aktivitas', 'id_tahun_akademik'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'is_valid' => 'boolean',
            'datas' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mahasiswa', 'id');
    }

    public function ptAsal(): BelongsTo
    {
        return $this->belongsTo(MPerguruanTinggi::class, 'id_pt_asal', 'id');
    }

    public function prodiAll(): BelongsTo
    {
        return $this->belongsTo(MProdiAll::class, 'id_prodi_all', 'id');
    }

    public function mahasiswaAktivitas(): BelongsTo
    {
        return $this->belongsTo(MahasiswaAktivitas::class, 'id_mahasiswa_aktivitas', 'id');
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik', 'id');
    }

    public function mahasiswaKonversiNilai(): HasMany
    {
        return $this->hasMany(MahasiswaKonversiNilai::class, 'id_mahasiswa_konversi');
    }
}