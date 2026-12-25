<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\UpdateMProdiAllData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateMProdiAllRequest extends FormRequest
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
        $entityId = (string) $this->route('mProdiAllId');

        return [
            'id_perguruan_tinggi' => ['sometimes', 'nullable', 'integer', Rule::exists('m_perguruan_tinggi', 'id')],
            'kode' => ['sometimes', 'nullable', 'string', 'max:50'],
            'prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'nullable', 'string', 'max:10'],
            'id_jenjang_pendidikan' => ['sometimes', 'nullable', 'integer', Rule::exists('m_jenjang_pendidikan', 'id')->whereNull('deleted_at')],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('m_prodi_all', 'id_feeder')->ignore($entityId, 'id')],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMProdiAllData
    {
        return new UpdateMProdiAllData(
            attributes: array_filter([
                'id_perguruan_tinggi' => $this->validated('id_perguruan_tinggi', null),
                'kode' => $this->validated('kode', null),
                'prodi' => $this->validated('prodi', null),
                'status' => $this->validated('status', null),
                'id_jenjang_pendidikan' => $this->validated('id_jenjang_pendidikan', null),
                'id_feeder' => $this->validated('id_feeder', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}