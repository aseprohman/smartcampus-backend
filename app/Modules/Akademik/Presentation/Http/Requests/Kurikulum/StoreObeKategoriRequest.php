<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeKategoriData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class StoreObeKategoriRequest extends FormRequest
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
            'kode' => ['sometimes', 'nullable', 'string', 'max:30'],
            'kategori' => ['required', 'string', 'max:100'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): CreateObeKategoriData
    {
        return new CreateObeKategoriData(
            attributes: array_filter([
                'kode' => $this->validated('kode', null),
                'kategori' => $this->validated('kategori', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}