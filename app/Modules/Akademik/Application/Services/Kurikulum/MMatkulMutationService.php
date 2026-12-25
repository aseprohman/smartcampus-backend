<?php

namespace App\Modules\Akademik\Application\Services\Kurikulum;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class MMatkulMutationService
{
    private const MODEL_CLASS = MMatkul::class;
    private const FILLABLE_FIELDS = ['kode', 'nama_matkul_ind', 'singkatan_matkul_ind', 'nama_matkul_eng', 'singkatan_matkul_eng', 'sks_teori', 'sks_praktikum', 'sks_praktikum_lapangan', 'is_active', 'min_bobot', 'id_matkul_sifat', 'id_matkul_kelompok', 'id_kurikulum_jenis', 'info', 'sks_simulasi', 'min_ipk', 'jml_pertemuan', 'semester', 'ada_sap', 'ada_silabus', 'ada_bahan_ajar', 'ada_acara_praktek', 'ada_diktat', 'id_feeder', 'is_change', 'id_prodi', 'is_wajib', 'is_matkul_praktikum'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): MMatkul
    {
        $model = $this->makeModel();

        $this->fill($model, $attributes);

        return $model;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function fill(Model $model, array $attributes): Model
    {
        foreach (self::FILLABLE_FIELDS as $field) {
            if (! array_key_exists($field, $attributes)) {
                continue;
            }

            $model->{$field} = $this->normalizeAttribute($field, $attributes[$field]);
        }

        return $model;
    }

    private function normalizeAttribute(string $column, mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);

        if (in_array($column, ['email', 'username', 'code', 'slug'], true)) {
            return Str::lower($value);
        }

        return $value;
    }

    private function makeModel(): MMatkul
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}