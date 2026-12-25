<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMKurikulumMatkulData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateMKurikulumMatkulRequest extends FormRequest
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
        $entityId = (string) $this->route('mKurikulumMatkulId');

        return [
            'id_matkul' => ['sometimes', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'semester' => ['sometimes', 'integer'],
            'info' => ['sometimes', 'nullable', 'array'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMKurikulumMatkulData
    {
        return new UpdateMKurikulumMatkulData(
            attributes: array_filter([
                'id_matkul' => $this->validated('id_matkul', null),
                'semester' => $this->validated('semester', null),
                'info' => $this->validated('info', null),
                'is_upload' => $this->validated('is_upload', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}