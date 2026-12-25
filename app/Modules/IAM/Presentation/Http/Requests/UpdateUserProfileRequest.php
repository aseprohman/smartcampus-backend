<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateUserProfileRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = [
        'id',
        'user_id',
        'created_at',
        'updated_at',
        'deleted_at',
        'created_by',
        'updated_by',
        'deleted_by',
        'password_hash',
        'token_hash',
        'client_secret_hash',
        'avatar_path',
        'is_system',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'full_name' => ['nullable', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:32'],
            'bio' => ['nullable', 'string'],
            'locale' => ['nullable', 'string', 'max:16'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'metadata' => ['nullable', 'array'],
            ...$this->prohibitedRules(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function profileData(): array
    {
        $validated = $this->validated();

        foreach (['first_name', 'last_name', 'full_name', 'phone', 'bio', 'locale', 'timezone'] as $field) {
            if (! array_key_exists($field, $validated)) {
                continue;
            }

            $validated[$field] = $this->normalizeString($validated[$field]);
        }

        return $validated;
    }

    private function normalizeString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function prohibitedRules(): array
    {
        $rules = [];

        foreach (self::PROHIBITED_FIELDS as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }
}
