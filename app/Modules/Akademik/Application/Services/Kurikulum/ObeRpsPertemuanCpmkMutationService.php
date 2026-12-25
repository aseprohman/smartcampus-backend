<?php

namespace App\Modules\Akademik\Application\Services\Kurikulum;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuanCpmk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class ObeRpsPertemuanCpmkMutationService
{
    private const MODEL_CLASS = ObeRpsPertemuanCpmk::class;
    private const FILLABLE_FIELDS = ['id_obe_rps_pertemuan', 'id_obe_cpmk_cpl', 'id_obe_sub_cpmk'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): ObeRpsPertemuanCpmk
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

    private function makeModel(): ObeRpsPertemuanCpmk
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}