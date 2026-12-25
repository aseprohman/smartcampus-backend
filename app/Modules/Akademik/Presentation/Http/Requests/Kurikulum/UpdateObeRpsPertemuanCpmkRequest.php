<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeRpsPertemuanCpmkData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateObeRpsPertemuanCpmkRequest extends FormRequest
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
        $entityId = (string) $this->route('obeRpsPertemuanCpmkId');

        return [
            'id_obe_rps_pertemuan' => ['sometimes', 'nullable', 'integer', Rule::exists('obe_rps_pertemuan', 'id')->whereNull('deleted_at')],
            'id_obe_cpmk_cpl' => ['sometimes', 'nullable', 'integer', Rule::exists('obe_cpmk_cpl', 'id')],
            'id_obe_sub_cpmk' => ['sometimes', 'nullable', 'integer', Rule::exists('obe_sub_cpmk', 'id')->whereNull('deleted_at')],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateObeRpsPertemuanCpmkData
    {
        return new UpdateObeRpsPertemuanCpmkData(
            attributes: array_filter([
                'id_obe_rps_pertemuan' => $this->validated('id_obe_rps_pertemuan', null),
                'id_obe_cpmk_cpl' => $this->validated('id_obe_cpmk_cpl', null),
                'id_obe_sub_cpmk' => $this->validated('id_obe_sub_cpmk', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}