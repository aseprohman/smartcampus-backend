<?php

namespace App\Modules\Akademik\Application\Services\Master;

use App\Modules\Akademik\Infrastructure\Eloquent\Master\MAgendaAkademik;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class MAgendaAkademikMutationService
{
    private const MODEL_CLASS = MAgendaAkademik::class;
    private const FILLABLE_FIELDS = ['agenda_akademik', 'keterangan', 'ordering', 'id_kategori_agenda', 'is_active', 'keycode'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): MAgendaAkademik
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

    private function makeModel(): MAgendaAkademik
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}