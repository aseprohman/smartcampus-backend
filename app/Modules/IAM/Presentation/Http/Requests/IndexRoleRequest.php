<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\IndexRoleData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexRoleRequest extends FormRequest
{
    private const SORTABLE_FIELDS = [
        'id',
        'code',
        'name',
        'status',
        'is_system',
        'is_assignable',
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

        foreach (['search', 'status', 'permission_id', 'user_id', 'sort_by', 'sort_direction'] as $field) {
            if ($this->has($field)) {
                $value = trim((string) $this->input($field));
                $merge[$field] = $value === '' ? null : strtolower($value);
            }
        }

        foreach (['is_system', 'is_assignable'] as $field) {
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
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'inactive'])],
            'is_system' => ['sometimes', 'boolean'],
            'is_assignable' => ['sometimes', 'boolean'],
            'permission_id' => ['sometimes', 'nullable', 'integer'],
            'user_id' => ['sometimes', 'nullable', 'integer'],
            'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(self::SORTABLE_FIELDS)],
            'sort_direction' => ['sometimes', 'nullable', 'string', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:' . $maxPerPage],
        ];
    }

    public function toData(): IndexRoleData
    {
        return new IndexRoleData(
            search: $this->normalizeNullableString($this->validated('search', null)),
            filters: array_filter([
                'status' => $this->normalizeNullableString($this->validated('status', null)),
                'is_system' => $this->validated('is_system', null),
                'is_assignable' => $this->validated('is_assignable', null),
                'permission_id' => $this->validated('permission_id', null),
                'user_id' => $this->validated('user_id', null),
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
            sortBy: $this->normalizeNullableString($this->validated('sort_by', null)),
            sortDirection: strtolower((string) $this->validated('sort_direction', 'asc')) === 'desc' ? 'desc' : 'asc',
            page: (int) $this->validated('page', 1),
            perPage: (int) $this->validated('per_page', 15),
        );
    }

    public function toFilterData(): array
    {
        $data = $this->toData();

        return array_filter([
            'search' => $data->search,
            ...$data->filters,
            'sort_by' => $data->sortBy,
            'sort_direction' => $data->sortDirection,
            'page' => $data->page,
            'per_page' => $data->perPage,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
