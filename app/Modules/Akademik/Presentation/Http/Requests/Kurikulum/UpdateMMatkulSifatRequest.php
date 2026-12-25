<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMMatkulSifatData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateMMatkulSifatRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // No string normalization rules inferred from schema.

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('mMatkulSifatId');

        return [
            'sifat' => ['sometimes', 'string', 'max:100'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('m_matkul_sifat', 'id_feeder')->ignore($entityId, 'id')->whereNull('deleted_at')],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMMatkulSifatData
    {
        return new UpdateMMatkulSifatData(
            attributes: array_filter([
                'sifat' => $this->validated('sifat', null),
                'id_feeder' => $this->validated('id_feeder', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}