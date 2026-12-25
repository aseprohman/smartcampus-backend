<?php

namespace App\Modules\Akademik\Application\Services\Aktivitas;

use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLaporan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class MahasiswaAktivitasLaporanMutationService
{
    private const MODEL_CLASS = MahasiswaAktivitasLaporan::class;

    private const FILLABLE_FIELDS = ['id_mahasiswa_aktivitas', 'tanggal', 'is_akhir', 'datas', 'id_file_laporan', 'is_approve_mentor', 'is_approve_pembimbing', 'notes'];

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function makeFilled(array $attributes): MahasiswaAktivitasLaporan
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

    private function makeModel(): MahasiswaAktivitasLaporan
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass;
    }
}
