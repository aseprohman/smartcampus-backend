<?php

namespace App\Modules\Akademik\Application\Services\Penilaian;

use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskripNilai;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class StudiTranskripNilaiMutationService
{
    private const MODEL_CLASS = StudiTranskripNilai::class;
    private const FILLABLE_FIELDS = ['id_matkul', 'bobot', 'grade', 'is_lulus', 'semester', 'id_studi_transkrip', 'nilai', 'sks', 'id_konversi_aktivitas', 'id_nilai_transfer', 'id_jadwal_kelas_matkul', 'id_mahasiswa'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): StudiTranskripNilai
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

    private function makeModel(): StudiTranskripNilai
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}