<?php

namespace App\Modules\Akademik\Application\Services\Dosen;

use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenSetingSks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class DosenSetingSksMutationService
{
    private const MODEL_CLASS = DosenSetingSks::class;
    private const FILLABLE_FIELDS = ['id_dosen', 'sks', 'id_tahun_akademik'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): DosenSetingSks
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

    private function makeModel(): DosenSetingSks
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}