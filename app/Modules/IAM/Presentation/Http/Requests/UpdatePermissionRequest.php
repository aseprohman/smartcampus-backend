<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\UpdatePermissionData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdatePermissionRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
        'created_by',
        'updated_by',
        'deleted_by',
        'password_hash',
        'token_hash',
        'client_secret_hash',
        'client_secret_encrypted',
        'is_system',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['module', 'category', 'status'] as $field) {
            if (! $this->has($field) || ! is_string($this->input($field))) {
                continue;
            }

            $value = trim($this->input($field));
            $merge[$field] = $value === '' ? null : strtolower($value);
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'module' => ['sometimes', 'nullable', 'string', 'max:64'],
            'category' => ['sometimes', 'nullable', 'string', 'max:64'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive'])],
            'is_assignable' => ['sometimes', 'boolean'],
            'metadata' => ['sometimes', 'nullable', 'array'],
            ...$this->prohibitedRules(),
        ];
    }

    public function toData(): UpdatePermissionData
    {
        $validated = $this->validated();

        return new UpdatePermissionData(
            name: $validated['name'] ?? null,
            description: $validated['description'] ?? null,
            module: $validated['module'] ?? null,
            category: $validated['category'] ?? null,
            status: $validated['status'] ?? null,
            isAssignable: array_key_exists('is_assignable', $validated) ? (bool) $validated['is_assignable'] : null,
            metadata: $validated['metadata'] ?? null,
        );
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
