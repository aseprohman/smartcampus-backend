<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\UpdateRoleData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class UpdateRoleRequest extends FormRequest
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
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code') && is_string($this->input('code'))) {
            $this->merge([
                'code' => Str::lower(trim($this->input('code'))),
            ]);
        }
    }

    public function rules(): array
    {
        $roleId = (string) $this->route('roleId');

        return [
            'code' => ['sometimes', 'string', 'max:64', Rule::unique('iam_roles', 'code')->ignore($roleId)->whereNull('deleted_at')],
            'name' => ['sometimes', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'locked', 'pending', 'archive'])],
            'is_assignable' => ['sometimes', 'boolean'],
            'is_lock' => ['sometimes', 'boolean'],
            'is_system' => ['sometimes', 'boolean'],
            'metadata' => ['sometimes', 'nullable', 'array'],
            // ...$this->prohibitedRules(),
        ];
    }

    public function toData(): UpdateRoleData
    {
        $validated = $this->validated();

        return new UpdateRoleData(
            code: $validated['code'] ?? null,
            name: $validated['name'] ?? null,
            description: $validated['description'] ?? null,
            status: $validated['status'] ?? null,
            isAssignable: array_key_exists('is_assignable', $validated) ? (bool) $validated['is_assignable'] : null,
            isLock: array_key_exists('is_lock', $validated) ? (bool) $validated['is_lock'] : null,
            isSystem: array_key_exists('is_system', $validated) ? (bool) $validated['is_system'] : null,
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
