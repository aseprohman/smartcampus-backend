<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\CreateMKurikulumJeniData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class StoreMKurikulumJeniRequest extends FormRequest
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
            'jenis' => ['required', 'string', 'max:100'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:200'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): CreateMKurikulumJeniData
    {
        return new CreateMKurikulumJeniData(
            attributes: array_filter([
                'jenis' => $this->validated('jenis', null),
                'keterangan' => $this->validated('keterangan', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}