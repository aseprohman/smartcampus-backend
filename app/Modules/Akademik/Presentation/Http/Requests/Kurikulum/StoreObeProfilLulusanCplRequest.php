<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeProfilLulusanCplData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class StoreObeProfilLulusanCplRequest extends FormRequest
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
        return [
            'id_obe_profil_lulusan' => ['required', 'integer', Rule::exists('obe_profil_lulusan', 'id')->whereNull('deleted_at')],
            'id_obe_cpl' => ['required', 'integer', Rule::exists('obe_cpl', 'id')->whereNull('deleted_at')],
            'bobot_kontribusi' => ['sometimes', 'nullable', 'numeric'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): CreateObeProfilLulusanCplData
    {
        return new CreateObeProfilLulusanCplData(
            attributes: array_filter([
                'id_obe_profil_lulusan' => $this->validated('id_obe_profil_lulusan', null),
                'id_obe_cpl' => $this->validated('id_obe_cpl', null),
                'bobot_kontribusi' => $this->validated('bobot_kontribusi', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}