<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeSubCpmkData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreObeSubCpmkRequest extends FormRequest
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
        return [
            'id_obe_cpmk_cpl' => ['required', 'integer', Rule::exists('obe_cpmk_cpl', 'id')],
            'kode' => ['required', 'string', 'max:50'],
            'deskripsi' => ['required', 'string', 'max:500'],
            'indikator' => ['sometimes', 'nullable', 'string', 'max:500'],
            'bobot_cpmk' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): CreateObeSubCpmkData
    {
        return new CreateObeSubCpmkData(
            attributes: array_filter([
                'id_obe_cpmk_cpl' => $this->validated('id_obe_cpmk_cpl', null),
                'kode' => $this->validated('kode', null),
                'deskripsi' => $this->validated('deskripsi', null),
                'indikator' => $this->validated('indikator', null),
                'bobot_cpmk' => $this->validated('bobot_cpmk', null),
                'is_active' => $this->validated('is_active', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}
