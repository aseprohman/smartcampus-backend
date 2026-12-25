<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\CreateMPerguruanTinggiData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class StoreMPerguruanTinggiRequest extends FormRequest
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
        return [
            'kode' => ['sometimes', 'nullable', 'string', 'max:50'],
            'nama_pt' => ['sometimes', 'nullable', 'string', 'max:100'],
            'nama_singkat' => ['sometimes', 'nullable', 'string', 'max:100'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('m_perguruan_tinggi', 'id_feeder')],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): CreateMPerguruanTinggiData
    {
        return new CreateMPerguruanTinggiData(
            attributes: array_filter([
                'kode' => $this->validated('kode', null),
                'nama_pt' => $this->validated('nama_pt', null),
                'nama_singkat' => $this->validated('nama_singkat', null),
                'id_feeder' => $this->validated('id_feeder', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}