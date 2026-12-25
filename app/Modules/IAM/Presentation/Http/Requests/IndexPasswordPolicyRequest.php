<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\IndexPasswordPolicyData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexPasswordPolicyRequest extends FormRequest
{
    private const SORTABLE_FIELDS = [
        'code',
        'name',
        'status',
        'is_default',
        'min_length',
        'max_age_days',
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

        foreach (['search', 'code', 'status', 'sort_by', 'sort_direction'] as $field) {
            if ($this->has($field)) {
                $value = trim((string) $this->input($field));
                $merge[$field] = $value === '' ? null : strtolower($value);
            }
        }

        foreach (['is_default', 'active', 'include_trashed', 'only_trashed'] as $field) {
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
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'inactive', 'disabled'])],
            'is_default' => ['sometimes', 'boolean'],
            'active' => ['sometimes', 'boolean'],
            'include_trashed' => ['sometimes', 'boolean'],
            'only_trashed' => ['sometimes', 'boolean'],
            'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(self::SORTABLE_FIELDS)],
            'sort_direction' => ['sometimes', 'nullable', 'string', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:' . $maxPerPage],
        ];
    }

    public function toData(): IndexPasswordPolicyData
    {
        return new IndexPasswordPolicyData(
            search: $this->normalizeNullableString($this->validated('search', null)),
            filters: array_filter([
                'code' => $this->normalizeNullableString($this->validated('code', null)),
                'status' => $this->normalizeNullableString($this->validated('status', null)),
                'is_default' => $this->validated('is_default', null),
                'active' => $this->validated('active', null),
                'include_trashed' => $this->validated('include_trashed', false),
                'only_trashed' => $this->validated('only_trashed', false),
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
            sortBy: $this->normalizeNullableString($this->validated('sort_by', null)),
            sortDirection: strtolower((string) $this->validated('sort_direction', 'asc')) === 'desc' ? 'desc' : 'asc',
            page: (int) $this->validated('page', 1),
            perPage: (int) $this->validated('per_page', 15),
        );
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
