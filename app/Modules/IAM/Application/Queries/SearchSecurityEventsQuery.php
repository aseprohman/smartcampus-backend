<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\SecurityEventRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class SearchSecurityEventsQuery
{
    private const RESERVED_KEYS = [
        'search',
        'filters',
        'sort_by',
        'sort_direction',
        'page',
        'per_page',
    ];

    private const FILTERABLE_FIELDS = [
        'event_id',
        'correlation_id',
        'actor_id',
        'actor_type',
        'entity_type',
        'entity_id',
        'event_type',
        'action',
        'status',
        'ip_address',
        'occurred_from',
        'occurred_until',
        'created_from',
        'created_until',
    ];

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

    public function __construct(
        private SecurityEventRepositoryInterface $securityEventRepository
    ) {}

    public function execute(array $criteria = []): LengthAwarePaginator
    {
        return $this->securityEventRepository->search(
            search: $this->normalizeSearch($criteria['search'] ?? null),
            filters: $this->normalizeFilters($criteria),
            sortBy: $this->normalizeSortBy($criteria['sort_by'] ?? null),
            sortDirection: $this->normalizeSortDirection($criteria['sort_direction'] ?? null),
            page: $this->normalizePage($criteria['page'] ?? 1),
            perPage: $this->normalizePerPage($criteria['per_page'] ?? 15),
        );
    }

    private function normalizeSearch(mixed $search): ?string
    {
        $search = trim((string) $search);

        return $search === '' ? null : $search;
    }

    private function normalizeFilters(array $criteria): array
    {
        $filters = [];

        if (isset($criteria['filters']) && is_array($criteria['filters'])) {
            $filters = $criteria['filters'];
        }

        foreach ($criteria as $key => $value) {
            if (in_array($key, self::RESERVED_KEYS, true)) {
                continue;
            }

            $filters[$key] = $value;
        }

        $normalized = [];

        foreach ($filters as $key => $value) {
            if (! in_array($key, self::FILTERABLE_FIELDS, true)) {
                continue;
            }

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

        if ($sortBy === '' || $sortBy === null || ! in_array($sortBy, self::SORTABLE_FIELDS, true)) {
            return null;
        }

        return $sortBy;
    }

    private function normalizeSortDirection(mixed $sortDirection): string
    {
        return strtolower((string) $sortDirection) === 'asc' ? 'asc' : 'desc';
    }

    private function normalizePage(mixed $page): int
    {
        return max((int) $page, 1);
    }

    private function normalizePerPage(mixed $perPage): int
    {
        $perPage = (int) $perPage;
        $maxPerPage = (int) config('core.api.max_per_page', 100);

        return min(max($perPage, 1), $maxPerPage);
    }
}
