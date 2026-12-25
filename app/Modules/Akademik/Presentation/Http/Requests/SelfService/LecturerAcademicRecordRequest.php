<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\SelfService;

use App\Modules\Akademik\Application\Services\SelfService\ResolveLecturerContextService;
use Illuminate\Foundation\Http\FormRequest;

class LecturerAcademicRecordRequest extends FormRequest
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
            'id_tahun_akademik' => ['nullable', 'integer', 'min:1'],
            'id_prodi' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function academicPeriodId(): ?int
    {
        $value = $this->validated('id_tahun_akademik');

        return $value === null ? null : (int) $value;
    }

    public function studyProgramId(): ?int
    {
        $value = $this->validated('id_prodi');

        return $value === null ? null : (int) $value;
    }

    public function resolveLecturerId(ResolveLecturerContextService $context): int
    {
        return $context->resolveForAuthenticatedUser(
            (string) $this->validated('lecturer_key'),
            $this->user(),
        );
    }
}
