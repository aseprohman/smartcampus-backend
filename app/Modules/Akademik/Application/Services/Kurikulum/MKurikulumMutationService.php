<?php

namespace App\Modules\Akademik\Application\Services\Kurikulum;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class MKurikulumMutationService
{
    private const MODEL_CLASS = MKurikulum::class;
    private const FILLABLE_FIELDS = ['id_prodi', 'kurikulum', 'tahun', 'studi_ideal', 'studi_max', 'info', 'is_active', 'sks_wajib', 'sks_pilihan', 'sks_lulus', 'id_feeder', 'mulai_berlaku'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): MKurikulum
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

    private function makeModel(): MKurikulum
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}