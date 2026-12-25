<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use Illuminate\Foundation\Http\FormRequest;

final class GenerateJadwalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_program_kuliah' => ['required', 'array', 'min:1'],
            'id_program_kuliah.*' => ['required', 'integer', 'min:1', 'distinct'],
            'id_tahun_akademik' => ['required', 'integer', 'min:1'],
            'replace_existing' => ['required', 'boolean'],
        ];
    }

    /** @return array{id_program_kuliah: array<int, int>, id_tahun_akademik: int, replace_existing: bool} */
    public function validatedPayload(): array
    {
        $validated = $this->validated();

        return [
            'id_program_kuliah' => array_map(
                static fn (mixed $id): int => (int) $id,
                $validated['id_program_kuliah'],
            ),
            'id_tahun_akademik' => (int) $validated['id_tahun_akademik'],
            'replace_existing' => (bool) $validated['replace_existing'],
        ];
    }
}
