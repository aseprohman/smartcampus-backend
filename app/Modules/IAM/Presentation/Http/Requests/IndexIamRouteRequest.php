<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\IndexIamRouteData;
use Illuminate\Foundation\Http\FormRequest;

final class IndexIamRouteRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'method',
        'uri_pattern',
        'permission_code',
        'id_system_features',
        'notes',
    ];

    private const RANGE_FIELD_RULES = [
        // No range-searchable columns detected from schema.
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'method' => ['sometimes', 'nullable', 'string', 'max:16'],
            'uri_pattern' => ['sometimes', 'nullable', 'string', 'max:255'],
            'permission_code' => ['sometimes', 'nullable', 'string', 'max:96'],
            'id_system_features' => ['sometimes', 'nullable', 'integer'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_method' => ['sometimes', 'nullable', 'string', 'max:16'],
            'search_uri_pattern' => ['sometimes', 'nullable', 'string', 'max:255'],
            'search_permission_code' => ['sometimes', 'nullable', 'string', 'max:96'],
            'search_id_system_features' => ['sometimes', 'nullable', 'integer'],
            'search_notes' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexIamRouteData
    {
        return new IndexIamRouteData(
            filters: $this->resolvedFilters(),
            search: $this->validated('search', null),
            page: (int) $this->validated('page', 1),
            perPage: (int) $this->validated('per_page', 15),
            sortBy: $this->validated('sort_by', null),
            sortDirection: $this->validated('sort_direction', $this->validated('sort_order', null)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvedFilters(): array
    {
        $filters = [];

        foreach (self::FILTERABLE_FIELDS as $field) {
            $value = $this->validated($field, null);

            if ($value !== null && $value !== '') {
                $filters[$field] = $value;
            }
        }

        foreach (self::FILTERABLE_FIELDS as $field) {
            $value = $this->validated('search_'.$field, null);

            if ($value !== null && $value !== '' && $value !== []) {
                $filters[$field] = ['search' => $value];
            }
        }

        foreach (array_keys(self::RANGE_FIELD_RULES) as $field) {
            $from = $this->validated('search_from_'.$field, null);
            $to = $this->validated('search_to_'.$field, null);

            if ($from === null && $to === null) {
                continue;
            }

            $filters[$field] = array_filter([
                'from' => $from,
                'to' => $to,
            ], static fn (mixed $value): bool => $value !== null && $value !== '');
        }

        return $filters;
    }
}
