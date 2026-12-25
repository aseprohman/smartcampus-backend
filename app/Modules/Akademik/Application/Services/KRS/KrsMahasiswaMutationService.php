<?php

namespace App\Modules\Akademik\Application\Services\KRS;

use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class KrsMahasiswaMutationService
{
    private const MODEL_CLASS = KrsMahasiswa::class;
    private const FILLABLE_FIELDS = ['id_prodi', 'id_mahasiswa', 'id_tahun_akademik', 'is_approve', 'is_mbkm', 'keterangan', 'tgl_approve', 'status'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): KrsMahasiswa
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

    private function makeModel(): KrsMahasiswa
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}