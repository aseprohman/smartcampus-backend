<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMKurikulumData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateMKurikulumRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_active')) {
            $normalizedIsActive = filter_var(
                $this->input('is_active'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsActive !== null) {
                $this->merge([
                    'is_active' => $normalizedIsActive,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('mKurikulumId');

        return [
            'id_prodi' => ['sometimes', 'integer', Rule::exists('m_prodi', 'id')->whereNull('deleted_at')],
            'kurikulum' => ['sometimes', 'string', 'max:100'],
            'tahun' => ['sometimes', 'integer'],
            'studi_ideal' => ['sometimes', 'integer'],
            'studi_max' => ['sometimes', 'nullable', 'integer'],
            'info' => ['sometimes', 'nullable', 'array'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'sks_wajib' => ['sometimes', 'nullable', 'integer'],
            'sks_pilihan' => ['sometimes', 'nullable', 'integer'],
            'sks_lulus' => ['sometimes', 'nullable', 'integer'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('m_kurikulum', 'id_feeder')->ignore($entityId, 'id')->whereNull('deleted_at')],
            'mulai_berlaku' => ['sometimes', 'nullable', 'date'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMKurikulumData
    {
        return new UpdateMKurikulumData(
            attributes: array_filter([
                'id_prodi' => $this->validated('id_prodi', null),
                'kurikulum' => $this->validated('kurikulum', null),
                'tahun' => $this->validated('tahun', null),
                'studi_ideal' => $this->validated('studi_ideal', null),
                'studi_max' => $this->validated('studi_max', null),
                'info' => $this->validated('info', null),
                'is_active' => $this->validated('is_active', null),
                'sks_wajib' => $this->validated('sks_wajib', null),
                'sks_pilihan' => $this->validated('sks_pilihan', null),
                'sks_lulus' => $this->validated('sks_lulus', null),
                'id_feeder' => $this->validated('id_feeder', null),
                'mulai_berlaku' => $this->validated('mulai_berlaku', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}