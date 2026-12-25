<?php

namespace App\Modules\Akademik\Application\Services\Dosen;

use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenPenugasan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class DosenPenugasanMutationService
{
    private const MODEL_CLASS = DosenPenugasan::class;
    private const FILLABLE_FIELDS = ['id_dosen', 'nomor', 'tanggal', 'tanggal_mulai', 'tahun', 'tgl_create', 'tgl_ptk_keluar', 'id_stat_pegawai', 'id_jns_keluar', 'id_ikatan_kerja', 'id_registrasi_dosen', 'id_prodi'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): DosenPenugasan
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

    private function makeModel(): DosenPenugasan
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}