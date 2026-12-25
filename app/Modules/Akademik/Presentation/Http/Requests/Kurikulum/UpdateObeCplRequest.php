<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeCplData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateObeCplRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_active')) {
            $normalizedIsActive = filter_var(
                $this->input('is_active'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsActive !== null) {
                $this->merge([
                    'is_active' => $normalizedIsActive,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('obeCplId');

        return [
            'kode' => ['sometimes', 'string', 'max:30'],
            'id_obe_kategori' => ['sometimes', 'integer', Rule::exists('obe_kategori', 'id')->whereNull('deleted_at')],
            'deskripsi' => ['sometimes', 'string', 'max:500'],
            'level_kkni' => ['sometimes', 'nullable', 'integer'],
            'taksonomi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'urutan' => ['sometimes', 'nullable', 'integer'],
            'is_active' => ['sometimes', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateObeCplData
    {
        return new UpdateObeCplData(
            attributes: array_filter([
                'kode' => $this->validated('kode', null),
                'id_obe_kategori' => $this->validated('id_obe_kategori', null),
                'deskripsi' => $this->validated('deskripsi', null),
                'level_kkni' => $this->validated('level_kkni', null),
                'taksonomi' => $this->validated('taksonomi', null),
                'urutan' => $this->validated('urutan', null),
                'is_active' => $this->validated('is_active', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}