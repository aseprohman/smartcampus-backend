<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\SelfService;

use Illuminate\Validation\Rule;

final class LecturerRpsAssessmentRequest extends LecturerAcademicRecordRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'id_obe_metode_assesment' => ['required', 'integer', Rule::exists('obe_metode_assesment', 'id')->whereNull('deleted_at')],
            'weight' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'maximum_score' => ['nullable', 'numeric', 'gt:0'],
            'is_rubric_based' => ['nullable', 'boolean'],
            'is_group_task' => ['nullable', 'boolean'],
        ];
    }
}
