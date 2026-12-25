<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\SelfService;

use App\Modules\Akademik\Application\Services\SelfService\ResolveLecturerContextService;
use Illuminate\Foundation\Http\FormRequest;

class LecturerKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'lecturer_key' => ['required', 'string', 'max:2048'],
            'id_semester' => ['nullable', 'integer', 'exists:m_tahun_akademik,id'],
        ];
    }

    public function resolveLecturerId(ResolveLecturerContextService $context): int
    {
        return $context->resolveForAuthenticatedUser(
            (string) $this->validated('lecturer_key'),
            $this->user(),
        );
    }
}
