<?php

namespace App\Modules\Akademik\Application\Services\Jadwal;

use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigMain;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class CpJadwalConfigMainMutationService
{
    private const MODEL_CLASS = CpJadwalConfigMain::class;
    private const FILLABLE_FIELDS = ['key_config', 'value_char', 'value_int', 'value_bool', 'value_jam', 'value_date', 'label'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): CpJadwalConfigMain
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

    private function makeModel(): CpJadwalConfigMain
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}