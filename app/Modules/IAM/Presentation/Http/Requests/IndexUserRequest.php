<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexUserRequest extends FormRequest
{
    private const SORTABLE_FIELDS = [
        'id',
        'username',
        'email',
        'status',
        'user_type',
        'email_verified_at',
        'last_login_at',
        'locked_at',
        'created_at',
        'updated_at',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['search', 'status', 'user_type', 'role_id', 'permission_id', 'sort_by', 'sort_direction'] as $field) {
            if ($this->has($field)) {
                $value = trim((string) $this->input($field));
                $merge[$field] = $value === '' ? null : strtolower($value);
            }
        }

        foreach (['is_system', 'is_assignable', 'locked', 'active', 'human', 'has_profile'] as $field) {
            if ($this->has($field)) {
                $merge[$field] = $this->boolean($field);
            }
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        $maxPerPage = (int) config('core.api.max_per_page', 100);

        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'inactive', 'locked'])],
            'user_type' => ['sometimes', 'nullable', 'string', 'max:32'],
            'is_system' => ['sometimes', 'boolean'],
            'is_assignable' => ['sometimes', 'boolean'],
            'locked' => ['sometimes', 'boolean'],
            'active' => ['sometimes', 'boolean'],
            'human' => ['sometimes', 'boolean'],
            'has_profile' => ['sometimes', 'boolean'],
            'role_id' => ['sometimes', 'nullable', 'integer'],
            'permission_id' => ['sometimes', 'nullable', 'integer'],
            'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(self::SORTABLE_FIELDS)],
            'sort_direction' => ['sometimes', 'nullable', 'string', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:' . $maxPerPage],
        ];
    }

    public function toFilterData(): array
    {
        return array_filter([
            'search' => $this->validated('search', null),
            'status' => $this->validated('status', null),
            'user_type' => $this->validated('user_type', null),
            'is_system' => $this->validated('is_system', null),
            'is_assignable' => $this->validated('is_assignable', null),
            'locked' => $this->validated('locked', null),
            'active' => $this->validated('active', null),
            'human' => $this->validated('human', null),
            'has_profile' => $this->validated('has_profile', null),
            'role_id' => $this->validated('role_id', null),
            'permission_id' => $this->validated('permission_id', null),
            'sort_by' => $this->validated('sort_by', null),
            'sort_direction' => $this->validated('sort_direction', 'asc'),
            'page' => (int) $this->validated('page', 1),
            'per_page' => (int) $this->validated('per_page', 15),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
