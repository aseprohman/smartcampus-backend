<?php

namespace App\Modules\Akademik\Application\Services\Kurikulum;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class ObeRpsMutationService
{
    private const MODEL_CLASS = ObeRps::class;
    private const FILLABLE_FIELDS = ['id_kurikulum_matkul', 'id_tahun_akademik', 'id_dosen_staff_penyusun', 'kode_dokumen', 'versi', 'deskripsi', 'pustaka', 'status', 'id_dosen_staff_approved_by', 'approved_at'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): ObeRps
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

    private function makeModel(): ObeRps
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}