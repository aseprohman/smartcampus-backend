<?php

namespace App\Modules\Akademik\Application\Services\Master;

use App\Modules\Akademik\Infrastructure\Eloquent\Master\MNilaiBobot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class MNilaiBobotMutationService
{
    private const MODEL_CLASS = MNilaiBobot::class;

    private const FILLABLE_FIELDS = ['nilai_min', 'nilai_max', 'bobot', 'grade', 'predikat_ind', 'predikat_eng', 'is_lulus', 'tgl_mulai', 'tgl_akhir', 'id_prodi', 'id_feeder', 'is_upload'];

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function makeFilled(array $attributes): MNilaiBobot
    {
        $model = $this->makeModel();

        $this->fill($model, $attributes);

        return $model;
    }

    /**
     * @param  array<string, mixed>  $attributes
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

    private function makeModel(): MNilaiBobot
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass;
    }
}
