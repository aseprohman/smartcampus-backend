<?php

namespace App\Modules\Akademik\Application\Services\Jadwal;

use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkulRealisasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class JadwalKelasMatkulRealisasiMutationService
{
    private const MODEL_CLASS = JadwalKelasMatkulRealisasi::class;
    private const FILLABLE_FIELDS = ['id_jadwal_kelas_matkul_planning', 'tanggal', 'id_matkul', 'sks', 'id_ruangan', 'jam_start', 'jam_end', 'id_dosen_pengawas', 'is_uts', 'is_uas', 'is_online', 'webinar', 'id_zoom_meeting'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): JadwalKelasMatkulRealisasi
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

    private function makeModel(): JadwalKelasMatkulRealisasi
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}