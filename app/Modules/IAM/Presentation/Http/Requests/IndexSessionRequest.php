<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexSessionRequest extends FormRequest
{
    private const SORTABLE_FIELDS = [
        'guard',
        'status',
        'last_activity_at',
        'expires_at',
        'revoked_at',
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

        foreach (['search', 'user_id', 'client_id', 'guard', 'status', 'correlation_id', 'sort_by', 'sort_direction'] as $field) {
            if ($this->has($field)) {
                $value = trim((string) $this->input($field));
                $merge[$field] = $value === '' ? null : strtolower($value);
            }
        }

        foreach (['active', 'revoked', 'expired'] as $field) {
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
            'user_id' => ['sometimes', 'nullable', 'integer'],
            'client_id' => ['sometimes', 'nullable', 'uuid'],
            'guard' => ['sometimes', 'nullable', 'string', 'max:64'],
            'status' => ['sometimes', 'nullable', 'string', 'max:32'],
            'correlation_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'active' => ['sometimes', 'boolean'],
            'revoked' => ['sometimes', 'boolean'],
            'expired' => ['sometimes', 'boolean'],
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
            'user_id' => $this->validated('user_id', null),
            'client_id' => $this->validated('client_id', null),
            'guard' => $this->validated('guard', null),
            'status' => $this->validated('status', null),
            'correlation_id' => $this->validated('correlation_id', null),
            'active' => $this->validated('active', null),
            'revoked' => $this->validated('revoked', null),
            'expired' => $this->validated('expired', null),
            'sort_by' => $this->validated('sort_by', null),
            'sort_direction' => $this->validated('sort_direction', 'asc'),
            'page' => (int) $this->validated('page', 1),
            'per_page' => (int) $this->validated('per_page', 15),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
