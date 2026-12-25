<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeAssesmentComponentData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateObeAssesmentComponentRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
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

        if ($this->exists('is_group_task')) {
            $normalizedIsGroupTask = filter_var(
                $this->input('is_group_task'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsGroupTask !== null) {
                $this->merge([
                    'is_group_task' => $normalizedIsGroupTask,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('obeAssesmentComponentId');

        return [
            'id_obe_metode_assesment' => ['sometimes', 'integer', Rule::exists('obe_metode_assesment', 'id')->whereNull('deleted_at')],
            'bobot_nilai_akhir' => ['sometimes', 'numeric'],
            'skor_maksimal' => ['sometimes', 'numeric'],
            'is_rubric_based' => ['sometimes', 'boolean'],
            'is_group_task' => ['sometimes', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateObeAssesmentComponentData
    {
        return new UpdateObeAssesmentComponentData(
            attributes: array_filter([
                'id_obe_metode_assesment' => $this->validated('id_obe_metode_assesment', null),
                'bobot_nilai_akhir' => $this->validated('bobot_nilai_akhir', null),
                'skor_maksimal' => $this->validated('skor_maksimal', null),
                'is_rubric_based' => $this->validated('is_rubric_based', null),
                'is_group_task' => $this->validated('is_group_task', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}