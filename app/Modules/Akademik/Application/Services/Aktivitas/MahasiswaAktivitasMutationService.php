<?php

namespace App\Modules\Akademik\Application\Services\Aktivitas;

use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class MahasiswaAktivitasMutationService
{
    private const MODEL_CLASS = MahasiswaAktivitas::class;

    private const FILLABLE_FIELDS = ['is_flagship', 'is_kelompok', 'id_jenis_aktivitas', 'id_prodi', 'id_tahun_akademik', 'judul', 'keterangan', 'lokasi', 'sk_tugas', 'tanggal_sk_tugas', 'tanggal_mulai', 'tanggal_selesai', 'id_feeder', 'is_approved', 'status', 'datas', 'is_mbkm', 'jenis_anggota', 'is_upload'];

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function makeFilled(array $attributes): MahasiswaAktivitas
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

    private function makeModel(): MahasiswaAktivitas
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass;
    }
}
