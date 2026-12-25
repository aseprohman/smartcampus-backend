<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Dosen;

use App\Modules\Akademik\Application\DTO\Dosen\UpdateDosenMatkulData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateDosenMatkulRequest extends FormRequest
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
        $entityId = (string) $this->route('dosenMatkulId');

        return [
            'id_dosen' => ['sometimes', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'id_matkul' => ['sometimes', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateDosenMatkulData
    {
        return new UpdateDosenMatkulData(
            attributes: array_filter([
                'id_dosen' => $this->validated('id_dosen', null),
                'id_matkul' => $this->validated('id_matkul', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}