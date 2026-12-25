<?php

namespace App\Modules\Akademik\Application\Services\Dosen;

use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMengajar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class DosenMengajarMutationService
{
    private const MODEL_CLASS = DosenMengajar::class;
    private const FILLABLE_FIELDS = ['id_dosen', 'id_tahun_akademik', 'id_matkul', 'id_jadwal_kelas_matkul', 'nama_kelas', 'rencana_pertemuan', 'realisasi_pertemuan'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): DosenMengajar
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

    private function makeModel(): DosenMengajar
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}