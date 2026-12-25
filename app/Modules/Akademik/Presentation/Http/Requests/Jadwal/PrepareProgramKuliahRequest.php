<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use Illuminate\Foundation\Http\FormRequest;

final class PrepareProgramKuliahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_program_kuliah' => ['required', 'integer', 'min:1'],
            'id_tahun_akademik' => ['required', 'integer', 'min:1'],
        ];
    }

    /** @return array{id_program_kuliah: int, id_tahun_akademik: int} */
    public function validatedPayload(): array
    {
        $validated = $this->validated();

        return [
            'id_program_kuliah' => (int) $validated['id_program_kuliah'],
            'id_tahun_akademik' => (int) $validated['id_tahun_akademik'],
        ];
    }
}
