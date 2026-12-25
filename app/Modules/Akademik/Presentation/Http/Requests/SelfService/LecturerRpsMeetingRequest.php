<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\SelfService;

final class LecturerRpsMeetingRequest extends LecturerAcademicRecordRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'week' => ['required', 'integer', 'min:1', 'max:32'], 'material' => ['required', 'string', 'max:500'], 'method' => ['nullable', 'string', 'max:200'], 'activity' => ['nullable', 'string', 'max:500'], 'duration' => ['nullable', 'integer', 'min:1', 'max:1440'], 'is_assessment' => ['nullable', 'boolean'], 'outcomes' => ['required', 'array', 'min:1'], 'outcomes.*.cpmk_id' => ['required', 'integer'], 'outcomes.*.sub_cpmk_id' => ['nullable', 'integer']];
    }
}
