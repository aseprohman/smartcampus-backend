<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexIdentityProviderRequest extends FormRequest
{
    private const SORTABLE_FIELDS = [
        'code',
        'name',
        'type',
        'status',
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

        foreach (['search', 'code', 'status', 'type', 'sort_by', 'sort_direction'] as $field) {
            if ($this->has($field)) {
                $value = trim((string) $this->input($field));
                $merge[$field] = $value === '' ? null : strtolower($value);
            }
        }

        foreach (['active', 'include_trashed', 'only_trashed'] as $field) {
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
            'code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'disabled', 'inactive'])],
            'type' => ['sometimes', 'nullable', 'string', 'max:64'],
            'active' => ['sometimes', 'boolean'],
            'include_trashed' => ['sometimes', 'boolean'],
            'only_trashed' => ['sometimes', 'boolean'],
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
            'code' => $this->validated('code', null),
            'status' => $this->validated('status', null),
            'type' => $this->validated('type', null),
            'active' => $this->validated('active', null),
            'include_trashed' => $this->validated('include_trashed', false),
            'only_trashed' => $this->validated('only_trashed', false),
            'sort_by' => $this->validated('sort_by', null),
            'sort_direction' => $this->validated('sort_direction', 'asc'),
            'page' => (int) $this->validated('page', 1),
            'per_page' => (int) $this->validated('per_page', 15),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
