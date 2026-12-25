<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeMetodePembelajaranData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class StoreObeMetodePembelajaranRequest extends FormRequest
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
            'metode' => ['required', 'string', 'max:50'],
            'deskripsi' => ['sometimes', 'nullable', 'string', 'max:300'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): CreateObeMetodePembelajaranData
    {
        return new CreateObeMetodePembelajaranData(
            attributes: array_filter([
                'metode' => $this->validated('metode', null),
                'deskripsi' => $this->validated('deskripsi', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}