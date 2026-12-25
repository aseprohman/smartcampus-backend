<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\KRS;

use Illuminate\Foundation\Http\FormRequest;

final class SubmitStudyPlanWorkflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid'],
            'context' => ['sometimes', 'array'],
        ];
    }
}
