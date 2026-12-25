<?php

namespace App\Modules\Akademik\Application\Services\Master;

use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class MTahunAkademikMutationService
{
    private const MODEL_CLASS = MTahunAkademik::class;
    private const FILLABLE_FIELDS = ['tahun_1', 'tahun_2', 'jenis', 'is_active', 'id_feeder', 'start_date', 'end_date'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): MTahunAkademik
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

    private function makeModel(): MTahunAkademik
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}