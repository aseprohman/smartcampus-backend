<?php

namespace App\Modules\Akademik\Application\Services\Kurikulum;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class ObeCpmkMutationService
{
    private const MODEL_CLASS = ObeCpmk::class;
    private const FILLABLE_FIELDS = ['id_kurikulum_matkul', 'kode', 'deskripsi', 'indikator', 'bobot_cpl', 'urutan', 'is_active'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): ObeCpmk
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

    private function makeModel(): ObeCpmk
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}
