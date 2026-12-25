<?php

namespace App\Modules\Akademik\Application\Services\Penilaian;

use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class MahasiswaNilaiMatkulMutationService
{
    private const MODEL_CLASS = MahasiswaNilaiMatkul::class;
    private const FILLABLE_FIELDS = ['id_mahasiswa', 'id_tahun_akademik', 'id_matkul', 'nilai', 'bobot', 'grade', 'is_lulus', 'is_publish', 'is_final', 'semester', 'id_krs_mahasiswa_matkul', 'is_upload', 'is_konversi', 'id_mahasiswa_konversi_nilai', 'is_transfer'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): MahasiswaNilaiMatkul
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

    private function makeModel(): MahasiswaNilaiMatkul
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}