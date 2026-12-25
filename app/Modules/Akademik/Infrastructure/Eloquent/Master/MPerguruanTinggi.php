<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Master;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\HR\Infrastructure\Eloquent\Profil\HrPendidikanTinggi;
use App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa\Mahasiswa;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversi;

class MPerguruanTinggi extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'm_perguruan_tinggi';

    protected $fillable = ['kode', 'nama_pt', 'nama_singkat', 'id_feeder'];

    protected $hidden = [];
    protected $appends = [
        'label',
    ];

    public function getLabelAttribute()
    {
        return $this->nama_pt;
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function hrPendidikanTinggi(): HasMany
    {
        return $this->hasMany(HrPendidikanTinggi::class, 'id_perguruan_tinggi');
    }

    public function mProdiAll(): HasMany
    {
        return $this->hasMany(MProdiAll::class, 'id_perguruan_tinggi');
    }

    public function mahasiswa(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'id_perguruan_tinggi_asal');
    }

    public function mahasiswaKonversi(): HasMany
    {
        return $this->hasMany(MahasiswaKonversi::class, 'id_pt_asal');
    }
}