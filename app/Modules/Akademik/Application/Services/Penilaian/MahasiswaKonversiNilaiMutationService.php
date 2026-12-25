<?php

namespace App\Modules\Akademik\Application\Services\Penilaian;

use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversiNilai;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class MahasiswaKonversiNilaiMutationService
{
    private const MODEL_CLASS = MahasiswaKonversiNilai::class;
    private const FILLABLE_FIELDS = ['id_mahasiswa_konversi', 'kode_mk_asal', 'mk_asal', 'sks_asal', 'nilai_asal', 'id_matkul', 'nilai', 'grade', 'sks', 'nilai_huruf_asal', 'id_feeder', 'id_transfer', 'id_konversi_aktivitas', 'id_anggota', 'is_kampus_merdeka', 'id_tahun_akademik', 'is_upload', 'nilai_angka', 'is_copy'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): MahasiswaKonversiNilai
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

    private function makeModel(): MahasiswaKonversiNilai
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}