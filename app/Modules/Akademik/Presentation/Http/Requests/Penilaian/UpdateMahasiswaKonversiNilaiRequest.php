<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Modules\Akademik\Application\DTO\Penilaian\UpdateMahasiswaKonversiNilaiData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateMahasiswaKonversiNilaiRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_kampus_merdeka')) {
            $normalizedIsKampusMerdeka = filter_var(
                $this->input('is_kampus_merdeka'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsKampusMerdeka !== null) {
                $this->merge([
                    'is_kampus_merdeka' => $normalizedIsKampusMerdeka,
                ]);
            }
        }

        if ($this->exists('is_upload')) {
            $normalizedIsUpload = filter_var(
                $this->input('is_upload'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsUpload !== null) {
                $this->merge([
                    'is_upload' => $normalizedIsUpload,
                ]);
            }
        }

        if ($this->exists('is_copy')) {
            $normalizedIsCopy = filter_var(
                $this->input('is_copy'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsCopy !== null) {
                $this->merge([
                    'is_copy' => $normalizedIsCopy,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('mahasiswaKonversiNilaiId');

        return [
            'kode_mk_asal' => ['sometimes', 'nullable', 'string', 'max:20'],
            'mk_asal' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sks_asal' => ['sometimes', 'nullable', 'integer'],
            'nilai_asal' => ['sometimes', 'nullable', 'numeric'],
            'id_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'nilai' => ['sometimes', 'nullable', 'numeric'],
            'grade' => ['sometimes', 'nullable', 'string', 'max:5'],
            'sks' => ['sometimes', 'nullable', 'integer'],
            'nilai_huruf_asal' => ['sometimes', 'nullable', 'string', 'max:3'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_transfer' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_konversi_aktivitas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_anggota' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_kampus_merdeka' => ['sometimes', 'nullable', 'boolean'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'nilai_angka' => ['sometimes', 'nullable', 'integer'],
            'is_copy' => ['sometimes', 'nullable', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMahasiswaKonversiNilaiData
    {
        return new UpdateMahasiswaKonversiNilaiData(
            attributes: array_filter([
                'kode_mk_asal' => $this->validated('kode_mk_asal', null),
                'mk_asal' => $this->validated('mk_asal', null),
                'sks_asal' => $this->validated('sks_asal', null),
                'nilai_asal' => $this->validated('nilai_asal', null),
                'id_matkul' => $this->validated('id_matkul', null),
                'nilai' => $this->validated('nilai', null),
                'grade' => $this->validated('grade', null),
                'sks' => $this->validated('sks', null),
                'nilai_huruf_asal' => $this->validated('nilai_huruf_asal', null),
                'id_feeder' => $this->validated('id_feeder', null),
                'id_transfer' => $this->validated('id_transfer', null),
                'id_konversi_aktivitas' => $this->validated('id_konversi_aktivitas', null),
                'id_anggota' => $this->validated('id_anggota', null),
                'is_kampus_merdeka' => $this->validated('is_kampus_merdeka', null),
                'id_tahun_akademik' => $this->validated('id_tahun_akademik', null),
                'is_upload' => $this->validated('is_upload', null),
                'nilai_angka' => $this->validated('nilai_angka', null),
                'is_copy' => $this->validated('is_copy', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}