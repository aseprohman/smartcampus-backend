<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\SecurityEventFilterData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexSecurityEventRequest extends FormRequest
{
    private const SORTABLE_FIELDS = [
        'event_id',
        'correlation_id',
        'actor_id',
        'actor_type',
        'entity_type',
        'entity_id',
        'event_type',
        'action',
        'status',
        'occurred_at',
        'created_at',
        'updated_at',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxPerPage = (int) config('core.api.max_per_page', 100);

        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'filters' => ['sometimes', 'array'],
            'filters.event_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'filters.correlation_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'filters.actor_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'filters.actor_type' => ['sometimes', 'nullable', 'string', 'max:64'],
            'filters.entity_type' => ['sometimes', 'nullable', 'string', 'max:64'],
            'filters.entity_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'filters.event_type' => ['sometimes', 'nullable', 'string', 'max:64'],
            'filters.action' => ['sometimes', 'nullable', 'string', 'max:64'],
            'filters.status' => ['sometimes', 'nullable', 'string', 'max:32'],
            'filters.ip_address' => ['sometimes', 'nullable', 'string', 'max:45'],
            'filters.occurred_from' => ['sometimes', 'nullable', 'date'],
            'filters.occurred_until' => ['sometimes', 'nullable', 'date'],
            'filters.created_from' => ['sometimes', 'nullable', 'date'],
            'filters.created_until' => ['sometimes', 'nullable', 'date'],
            'sort_by' => ['sometimes', 'nullable', 'string', Rule::in(self::SORTABLE_FIELDS)],
            'sort_direction' => ['sometimes', 'nullable', 'string', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:'.$maxPerPage],
        ];
    }

    public function toData(): SecurityEventFilterData
    {
        return new SecurityEventFilterData(
            search: $this->normalizeSearch($this->validated('search', null)),
            filters: $this->normalizeFilters((array) $this->validated('filters', [])),
            sortBy: $this->normalizeSortBy($this->validated('sort_by', null)),
            sortDirection: $this->normalizeSortDirection($this->validated('sort_direction', null)),
            page: (int) $this->validated('page', 1),
            perPage: (int) $this->validated('per_page', 15),
        );
    }

    private function normalizeSearch(mixed $search): ?string
    {
        $search = trim((string) $search);

        return $search === '' ? null : $search;
    }

    private function normalizeFilters(array $filters): array
    {
        $normalized = [];

        foreach ($filters as $key => $value) {
            if ($value === null) {
                continue;
            }

            if (is_string($value)) {
                $value = trim($value);

                if ($value === '') {
                    continue;
                }
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    private function normalizeSortBy(mixed $sortBy): ?string
    {
        $sortBy = is_string($sortBy) ? trim($sortBy) : null;

        return $sortBy === '' ? null : $sortBy;
    }

    private function normalizeSortDirection(mixed $sortDirection): string
    {
        return strtolower((string) $sortDirection) === 'asc' ? 'asc' : 'desc';
    }
}
