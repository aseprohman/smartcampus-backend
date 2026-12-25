<?php

namespace App\Modules\Akademik\Application\Services\Master;

use App\Modules\Akademik\Infrastructure\Eloquent\Master\ProgramKuliah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class ProgramKuliahMutationService
{
    private const MODEL_CLASS = ProgramKuliah::class;
    private const FILLABLE_FIELDS = ['id_prodi', 'id_tahun_akademik', 'is_active', 'quotas', 'info', 'id_prodi_kelas', 'id_kurikulum', 'target_mahasiswa', 'jml_ikut_seleksi', 'jml_lulus_seleksi', 'jml_daftar_ulang', 'jml_mundur', 'jml_mgu_pertemuan', 'tgl_awal', 'tgl_akhir'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): ProgramKuliah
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

    private function makeModel(): ProgramKuliah
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}