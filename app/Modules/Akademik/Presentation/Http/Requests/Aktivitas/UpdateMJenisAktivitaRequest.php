<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMJenisAktivitaData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMJenisAktivitaRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('kampus_merdeka')) {
            $normalizedKampusMerdeka = filter_var(
                $this->input('kampus_merdeka'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedKampusMerdeka !== null) {
                $this->merge([
                    'kampus_merdeka' => $normalizedKampusMerdeka,
                ]);
            }
        }

        if ($this->exists('is_mbkm')) {
            $normalizedIsMbkm = filter_var(
                $this->input('is_mbkm'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsMbkm !== null) {
                $this->merge([
                    'is_mbkm' => $normalizedIsMbkm,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('mJenisAktivitaId');

        return [
            'jenis_aktivitas' => ['sometimes', 'string', 'max:100'],
            'kampus_merdeka' => ['sometimes', 'nullable', 'boolean'],
            'id_feeder' => ['sometimes', 'nullable', 'integer', Rule::unique('m_jenis_aktivitas', 'id_feeder')->ignore($entityId, 'id')->whereNull('deleted_at')],
            'is_mbkm' => ['sometimes', 'nullable', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMJenisAktivitaData
    {
        return new UpdateMJenisAktivitaData(
            attributes: array_filter([
                'jenis_aktivitas' => $this->validated('jenis_aktivitas', null),
                'kampus_merdeka' => $this->validated('kampus_merdeka', null),
                'id_feeder' => $this->validated('id_feeder', null),
                'is_mbkm' => $this->validated('is_mbkm', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}
