<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\SelfService;

use Illuminate\Validation\Rule;

final class LecturerStudyPlanReviewRequest extends LecturerKeyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'decision' => ['required', 'string', Rule::in(['approve', 'reject'])],
            'notes' => ['nullable', 'string', 'max:200', 'required_if:decision,reject'],
        ];
    }
}
