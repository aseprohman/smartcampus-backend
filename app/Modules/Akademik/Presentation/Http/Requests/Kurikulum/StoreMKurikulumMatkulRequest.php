<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\StoreMKurikulumMatkulData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreMKurikulumMatkulRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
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
        return [
            'id_matkul' => ['required', 'array', 'min:1'],
            'id_matkul.*' => ['required', 'integer', 'distinct', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'semester' => ['required', 'integer'],
            'info' => ['sometimes', 'nullable', 'array'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): StoreMKurikulumMatkulData
    {
        return new StoreMKurikulumMatkulData(
            idMatkul: array_map(
                static fn (mixed $id): int => (int) $id,
                (array) $this->validated('id_matkul', [])
            ),
            sharedAttributes: array_filter([
                'semester' => $this->validated('semester', null),
                'info' => $this->validated('info', null),
                'is_upload' => $this->validated('is_upload', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}
