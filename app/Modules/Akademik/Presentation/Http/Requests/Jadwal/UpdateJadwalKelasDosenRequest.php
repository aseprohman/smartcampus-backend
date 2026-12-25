<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\UpdateJadwalKelasDosenData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateJadwalKelasDosenRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_primary')) {
            $normalizedIsPrimary = filter_var(
                $this->input('is_primary'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsPrimary !== null) {
                $this->merge([
                    'is_primary' => $normalizedIsPrimary,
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

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('jadwalKelasDosenId');

        return [
            'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('jadwal_kelas_matkul', 'id')->whereNull('deleted_at')],
            'id_dosen' => ['sometimes', 'nullable', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'is_primary' => ['sometimes', 'nullable', 'boolean'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'id_aktivitas_mengajar' => ['sometimes', 'nullable', 'string', 'max:100'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateJadwalKelasDosenData
    {
        return new UpdateJadwalKelasDosenData(
            attributes: array_filter([
                'id_jadwal_kelas_matkul' => $this->validated('id_jadwal_kelas_matkul', null),
                'id_dosen' => $this->validated('id_dosen', null),
                'is_primary' => $this->validated('is_primary', null),
                'is_upload' => $this->validated('is_upload', null),
                'id_aktivitas_mengajar' => $this->validated('id_aktivitas_mengajar', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}