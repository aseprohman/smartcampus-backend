<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMKurikulumJeniData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateMKurikulumJeniRequest extends FormRequest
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
        $entityId = (string) $this->route('mKurikulumJeniId');

        return [
            'jenis' => ['sometimes', 'string', 'max:100'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:200'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMKurikulumJeniData
    {
        return new UpdateMKurikulumJeniData(
            attributes: array_filter([
                'jenis' => $this->validated('jenis', null),
                'keterangan' => $this->validated('keterangan', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}