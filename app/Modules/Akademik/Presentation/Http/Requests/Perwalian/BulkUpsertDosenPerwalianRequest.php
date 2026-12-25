<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Perwalian;

use App\Modules\Akademik\Application\DTO\Perwalian\BulkUpsertDosenPerwalianItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertDosenPerwalianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_dosen' => [
                'required',
                'integer',
                Rule::exists('dosen_staff', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_dosen', true),
            ],
            'mahasiswa_ids' => ['required', 'array', 'min:1'],
            'mahasiswa_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('mahasiswa', 'id')->whereNull('deleted_at'),
            ],
            'id_tahun_akademik' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function toData(): BulkUpsertDosenPerwalianItemData
    {
        return new BulkUpsertDosenPerwalianItemData(
            dosenId: (int) $this->validated('id_dosen'),
            mahasiswaIds: array_map('intval', (array) $this->validated('mahasiswa_ids', [])),
            tahunAkademikId: $this->validated('id_tahun_akademik') !== null
                ? (int) $this->validated('id_tahun_akademik')
                : null,
        );
    }
}
