<?php

namespace App\Modules\Akademik\Application\Services\Kurikulum;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeAssesmentComponent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class ObeAssesmentComponentMutationService
{
    private const MODEL_CLASS = ObeAssesmentComponent::class;
    private const FILLABLE_FIELDS = ['id_obe_rps', 'id_obe_metode_assesment', 'bobot_nilai_akhir', 'skor_maksimal', 'is_rubric_based', 'is_group_task'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): ObeAssesmentComponent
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

    private function makeModel(): ObeAssesmentComponent
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}