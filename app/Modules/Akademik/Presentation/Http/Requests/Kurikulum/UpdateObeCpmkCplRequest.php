<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeCpmkCplData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateObeCpmkCplRequest extends FormRequest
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
        $entityId = (string) $this->route('obeCpmkCplId');

        return [
            'id_obe_cpmk' => ['sometimes', 'integer', Rule::exists('obe_cpmk', 'id')->whereNull('deleted_at')],
            'id_obe_cpl' => ['sometimes', 'integer', Rule::exists('obe_cpl', 'id')->whereNull('deleted_at')],
            'bobot_kontribusi' => ['sometimes', 'numeric'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateObeCpmkCplData
    {
        return new UpdateObeCpmkCplData(
            attributes: array_filter([
                'id_obe_cpmk' => $this->validated('id_obe_cpmk', null),
                'id_obe_cpl' => $this->validated('id_obe_cpl', null),
                'bobot_kontribusi' => $this->validated('bobot_kontribusi', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}