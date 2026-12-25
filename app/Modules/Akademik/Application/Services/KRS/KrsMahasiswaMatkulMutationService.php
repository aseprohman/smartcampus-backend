<?php

namespace App\Modules\Akademik\Application\Services\KRS;

use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class KrsMahasiswaMatkulMutationService
{
    private const MODEL_CLASS = KrsMahasiswaMatkul::class;
    private const FILLABLE_FIELDS = ['id_krs_mahasiswa', 'id_matkul', 'sks', 'id_jadwal_kelas_matkul', 'is_upload', 'is_approve', 'notes', 'is_mbkm', 'status'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): KrsMahasiswaMatkul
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

    private function makeModel(): KrsMahasiswaMatkul
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}