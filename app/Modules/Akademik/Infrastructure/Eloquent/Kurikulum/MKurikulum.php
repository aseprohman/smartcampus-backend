<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\ProgramKuliah;

class MKurikulum extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'm_kurikulum';

    protected $fillable = ['id_prodi', 'kurikulum', 'tahun', 'studi_ideal', 'studi_max', 'info', 'is_active', 'sks_wajib', 'sks_pilihan', 'sks_lulus', 'id_feeder', 'mulai_berlaku'];

    protected $hidden = [];
    protected $appends = [
        'label',
    ];

    public function getLabelAttribute()
    {
        return $this->kurikulum;
    }

    protected function casts(): array
    {
        return [
            'info' => 'array',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
            'mulai_berlaku' => 'date',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(MProdi::class, 'id_prodi', 'id');
    }

    public function mKurikulumBatasSks(): HasMany
    {
        return $this->hasMany(MKurikulumBatasSks::class, 'id_kurikulum');
    }

    public function mKurikulumDokumen(): HasMany
    {
        return $this->hasMany(MKurikulumDokumen::class, 'id_kurikulum');
    }

    public function mKurikulumMatkul(): HasMany
    {
        return $this->hasMany(MKurikulumMatkul::class, 'id_kurikulum');
    }

    public function obeCpl(): HasMany
    {
        return $this->hasMany(ObeCpl::class, 'id_kurikulum');
    }

    public function obeProfilLulusan(): HasMany
    {
        return $this->hasMany(ObeProfilLulusan::class, 'id_kurikulum');
    }

    public function programKuliah(): HasMany
    {
        return $this->hasMany(ProgramKuliah::class, 'id_kurikulum');
    }
}