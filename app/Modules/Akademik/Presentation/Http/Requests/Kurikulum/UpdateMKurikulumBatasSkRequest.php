<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMKurikulumBatasSkData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateMKurikulumBatasSkRequest extends FormRequest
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
        $entityId = (string) $this->route('mKurikulumBatasSkId');

        return [
            'ipk_start' => ['sometimes', 'numeric'],
            'ipk_end' => ['sometimes', 'numeric'],
            'jml_sks' => ['sometimes', 'nullable', 'integer'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:200'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMKurikulumBatasSkData
    {
        return new UpdateMKurikulumBatasSkData(
            attributes: array_filter([
                'ipk_start' => $this->validated('ipk_start', null),
                'ipk_end' => $this->validated('ipk_end', null),
                'jml_sks' => $this->validated('jml_sks', null),
                'keterangan' => $this->validated('keterangan', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}