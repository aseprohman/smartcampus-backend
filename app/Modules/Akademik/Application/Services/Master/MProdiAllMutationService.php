<?php

namespace App\Modules\Akademik\Application\Services\Master;

use App\Modules\Akademik\Infrastructure\Eloquent\Master\MProdiAll;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class MProdiAllMutationService
{
    private const MODEL_CLASS = MProdiAll::class;
    private const FILLABLE_FIELDS = ['id_perguruan_tinggi', 'kode', 'prodi', 'status', 'id_jenjang_pendidikan', 'id_feeder'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): MProdiAll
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

    private function makeModel(): MProdiAll
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}