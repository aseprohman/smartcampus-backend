<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeProfilLulusanData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateObeProfilLulusanRequest extends FormRequest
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
        $entityId = (string) $this->route('obeProfilLulusanId');

        return [
            'kode' => ['sometimes', 'string', 'max:30'],
            'profil_lulusan' => ['sometimes', 'string', 'max:200'],
            'deskripsi' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateObeProfilLulusanData
    {
        return new UpdateObeProfilLulusanData(
            attributes: array_filter([
                'kode' => $this->validated('kode', null),
                'profil_lulusan' => $this->validated('profil_lulusan', null),
                'deskripsi' => $this->validated('deskripsi', null),
                'is_active' => $this->validated('is_active', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}