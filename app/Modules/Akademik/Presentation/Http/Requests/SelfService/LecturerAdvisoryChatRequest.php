<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\SelfService;

use Illuminate\Validation\Rule;

final class LecturerAdvisoryChatRequest extends LecturerKeyRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'student_id' => ['required', 'integer', Rule::exists('mahasiswa', 'id')->whereNull('deleted_at')],
        ];
    }
}
