<?php

namespace App\Modules\Akademik\Application\Services\Penilaian;

use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskrip;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class StudiTranskripMutationService
{
    private const MODEL_CLASS = StudiTranskrip::class;
    private const FILLABLE_FIELDS = ['id_mahasiswa', 'nomor_ijasah', 'nomor_transkrip', 'tgl_lulus', 'total_sks', 'ipk', 'judul_ind', 'judul_en', 'kota', 'tanggal', 'ketua_baak', 'nidn_baak', 'is_final', 'jalur', 'bimbingan_awal', 'bimbingan_akhir', 'keterangan', 'skhun', 'no_peserta_ujian', 'sert_prof', 'a_pindah_mhs_asing', 'id_pt_asal', 'id_prodi_asal', 'bidang_mayor', 'bidang_minor', 'no_sertifikat_profesi'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): StudiTranskrip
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

    private function makeModel(): StudiTranskrip
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}