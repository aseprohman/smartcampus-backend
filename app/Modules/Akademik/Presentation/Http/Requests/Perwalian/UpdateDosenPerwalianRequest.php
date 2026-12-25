<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Perwalian;

use App\Modules\Akademik\Application\DTO\Perwalian\UpdateDosenPerwalianData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateDosenPerwalianRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // No string normalization rules inferred from schema.

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('dosenPerwalianId');

        return [
            'id_mahasiswa' => ['sometimes', 'nullable', 'integer', Rule::exists('mahasiswa', 'id')->whereNull('deleted_at')],
            'id_dosen' => ['sometimes', 'nullable', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateDosenPerwalianData
    {
        return new UpdateDosenPerwalianData(
            attributes: array_filter([
                'id_mahasiswa' => $this->validated('id_mahasiswa', null),
                'id_dosen' => $this->validated('id_dosen', null),
                'id_tahun_akademik' => $this->validated('id_tahun_akademik', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}