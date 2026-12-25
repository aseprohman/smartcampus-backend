<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Modules\Akademik\Application\DTO\Penilaian\UpdateMahasiswaNilaiMatkulData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateMahasiswaNilaiMatkulRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_lulus')) {
            $normalizedIsLulus = filter_var(
                $this->input('is_lulus'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsLulus !== null) {
                $this->merge([
                    'is_lulus' => $normalizedIsLulus,
                ]);
            }
        }

        if ($this->exists('is_publish')) {
            $normalizedIsPublish = filter_var(
                $this->input('is_publish'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsPublish !== null) {
                $this->merge([
                    'is_publish' => $normalizedIsPublish,
                ]);
            }
        }

        if ($this->exists('is_final')) {
            $normalizedIsFinal = filter_var(
                $this->input('is_final'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsFinal !== null) {
                $this->merge([
                    'is_final' => $normalizedIsFinal,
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

        if ($this->exists('is_konversi')) {
            $normalizedIsKonversi = filter_var(
                $this->input('is_konversi'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsKonversi !== null) {
                $this->merge([
                    'is_konversi' => $normalizedIsKonversi,
                ]);
            }
        }

        if ($this->exists('is_transfer')) {
            $normalizedIsTransfer = filter_var(
                $this->input('is_transfer'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsTransfer !== null) {
                $this->merge([
                    'is_transfer' => $normalizedIsTransfer,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('mahasiswaNilaiMatkulId');

        return [
            'id_mahasiswa' => ['sometimes', 'integer', Rule::exists('mahasiswa', 'id')->whereNull('deleted_at')],
            'id_tahun_akademik' => ['sometimes', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'id_matkul' => ['sometimes', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'nilai' => ['sometimes', 'nullable', 'numeric'],
            'bobot' => ['sometimes', 'numeric'],
            'grade' => ['sometimes', 'string', 'max:3'],
            'is_lulus' => ['sometimes', 'nullable', 'boolean'],
            'is_publish' => ['sometimes', 'nullable', 'boolean'],
            'is_final' => ['sometimes', 'nullable', 'boolean'],
            'semester' => ['sometimes', 'nullable', 'integer'],
            'id_krs_mahasiswa_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('krs_mahasiswa_matkul', 'id')->whereNull('deleted_at'), Rule::unique('mahasiswa_nilai_matkul', 'id_krs_mahasiswa_matkul')->ignore($entityId, 'id')->whereNull('deleted_at')],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'is_konversi' => ['sometimes', 'nullable', 'boolean'],
            'id_mahasiswa_konversi_nilai' => ['sometimes', 'nullable', 'integer', Rule::exists('mahasiswa_konversi_nilai', 'id')->whereNull('deleted_at')],
            'is_transfer' => ['sometimes', 'nullable', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMahasiswaNilaiMatkulData
    {
        return new UpdateMahasiswaNilaiMatkulData(
            attributes: array_filter([
                'id_mahasiswa' => $this->validated('id_mahasiswa', null),
                'id_tahun_akademik' => $this->validated('id_tahun_akademik', null),
                'id_matkul' => $this->validated('id_matkul', null),
                'nilai' => $this->validated('nilai', null),
                'bobot' => $this->validated('bobot', null),
                'grade' => $this->validated('grade', null),
                'is_lulus' => $this->validated('is_lulus', null),
                'is_publish' => $this->validated('is_publish', null),
                'is_final' => $this->validated('is_final', null),
                'semester' => $this->validated('semester', null),
                'id_krs_mahasiswa_matkul' => $this->validated('id_krs_mahasiswa_matkul', null),
                'is_upload' => $this->validated('is_upload', null),
                'is_konversi' => $this->validated('is_konversi', null),
                'id_mahasiswa_konversi_nilai' => $this->validated('id_mahasiswa_konversi_nilai', null),
                'is_transfer' => $this->validated('is_transfer', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}