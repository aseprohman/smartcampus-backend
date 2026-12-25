<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Dosen;

use App\Modules\Akademik\Application\DTO\Dosen\CreateDosenMatkulData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreDosenMatkulRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_dosen' => ['required', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'id_matkul' => ['required', 'array', 'min:1'],
            'id_matkul.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('m_matkul', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function toData(): CreateDosenMatkulData
    {
        return new CreateDosenMatkulData(
            dosenId: (int) $this->validated('id_dosen'),
            matkulIds: array_map('intval', (array) $this->validated('id_matkul', [])),
        );
    }
}
