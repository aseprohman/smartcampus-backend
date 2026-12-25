<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeRpsPertemuanData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


final class UpdateObeRpsPertemuanRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('cpmk_subcpmk_mode')) {
            $this->merge([
                'cpmk_subcpmk_mode' => strtolower(trim((string) $this->input('cpmk_subcpmk_mode'))),
            ]);
        }

        if ($this->exists('is_assesment')) {
            $normalizedIsAssesment = filter_var(
                $this->input('is_assesment'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsAssesment !== null) {
                $this->merge([
                    'is_assesment' => $normalizedIsAssesment,
                ]);
            }
        }

        if ($this->exists('is_group_based')) {
            $normalizedIsGroupBased = filter_var(
                $this->input('is_group_based'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsGroupBased !== null) {
                $this->merge([
                    'is_group_based' => $normalizedIsGroupBased,
                ]);
            }
        }

        if ($this->exists('is_rubric_based')) {
            $normalizedIsRubricBased = filter_var(
                $this->input('is_rubric_based'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsRubricBased !== null) {
                $this->merge([
                    'is_rubric_based' => $normalizedIsRubricBased,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('obeRpsPertemuanId');

        return [
            'minggu_ke' => ['sometimes', 'integer'],
            'materi' => ['sometimes', 'string', 'max:500'],
            'metode' => ['sometimes', 'nullable', 'string', 'max:200'],
            'aktivitas' => ['sometimes', 'nullable', 'string', 'max:500'],
            'estimasi_waktu' => ['sometimes', 'nullable', 'integer'],
            'is_assesment' => ['sometimes', 'nullable', 'boolean'],
            'id_obe_metode_assesment' => ['sometimes', 'nullable', 'integer', Rule::exists('obe_metode_assesment', 'id')->whereNull('deleted_at')],
            'is_group_based' => ['sometimes', 'nullable', 'boolean'],
            'is_rubric_based' => ['sometimes', 'nullable', 'boolean'],
            'cpmk_subcpmk_mode' => ['required_with:cpmk_subcpmk_ids', Rule::in(['cpmk', 'subcpmk'])],
            'cpmk_subcpmk_ids' => ['required_with:cpmk_subcpmk_mode', 'array', 'min:1'],
            'cpmk_subcpmk_ids.*' => [
                'integer',
                'distinct',
                $this->cpmkSubcpmkExistsRule(),
            ],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateObeRpsPertemuanData
    {
        return new UpdateObeRpsPertemuanData(
            attributes: array_filter([
                'minggu_ke' => $this->validated('minggu_ke', null),
                'materi' => $this->validated('materi', null),
                'metode' => $this->validated('metode', null),
                'aktivitas' => $this->validated('aktivitas', null),
                'estimasi_waktu' => $this->validated('estimasi_waktu', null),
                'is_assesment' => $this->validated('is_assesment', null),
                'id_obe_metode_assesment' => $this->validated('id_obe_metode_assesment', null),
                'is_group_based' => $this->validated('is_group_based', null),
                'is_rubric_based' => $this->validated('is_rubric_based', null),
            ], static fn (mixed $value): bool => $value !== null),
            cpmkSubcpmkMode: $this->validated('cpmk_subcpmk_mode'),
            cpmkSubcpmkIds: $this->exists('cpmk_subcpmk_ids')
                ? array_map(
                    static fn (mixed $id): int => (int) $id,
                    (array) $this->validated('cpmk_subcpmk_ids', []),
                )
                : null,
        );
    }

    private function cpmkSubcpmkExistsRule(): mixed
    {
        if ($this->input('cpmk_subcpmk_mode') === 'cpmk') {
            return Rule::exists('obe_cpmk_cpl', 'id');
        }

        return Rule::exists('obe_sub_cpmk', 'id')->whereNull('deleted_at');
    }
}
