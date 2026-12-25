<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\IndexRoutesPermissionData;
use Illuminate\Foundation\Http\FormRequest;

final class IndexRoutesPermissionRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id_iam_routes',
        'id_iam_permissions',
    ];

    private const RANGE_FIELD_RULES = [
        'id_iam_routes' => ['sometimes', 'nullable', 'integer'],
        'id_iam_permissions' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_iam_routes' => ['sometimes', 'nullable', 'integer'],
            'id_iam_permissions' => ['sometimes', 'nullable', 'integer'],
            'search_id_iam_routes' => ['sometimes', 'nullable', 'integer'],
            'search_id_iam_permissions' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_iam_routes' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_iam_routes' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_iam_permissions' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_iam_permissions' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexRoutesPermissionData
    {
        return new IndexRoutesPermissionData(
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