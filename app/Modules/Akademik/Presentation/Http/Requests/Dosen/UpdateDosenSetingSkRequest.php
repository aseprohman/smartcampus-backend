<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Dosen;

use App\Modules\Akademik\Application\DTO\Dosen\UpdateDosenSetingSkData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateDosenSetingSkRequest extends FormRequest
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
        $entityId = (string) $this->route('dosenSetingSkId');

        return [
            'id_dosen' => ['sometimes', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'sks' => ['sometimes', 'nullable', 'integer'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateDosenSetingSkData
    {
        return new UpdateDosenSetingSkData(
            attributes: array_filter([
                'id_dosen' => $this->validated('id_dosen', null),
                'sks' => $this->validated('sks', null),
                'id_tahun_akademik' => $this->validated('id_tahun_akademik', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}