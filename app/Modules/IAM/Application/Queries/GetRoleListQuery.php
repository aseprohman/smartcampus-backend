<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Application\DTO\IndexRoleData;
use App\Modules\IAM\Domain\Contracts\RoleRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetRoleListQuery
{
    private const RESERVED_KEYS = [
        'search',
        'filters',
        'sort_by',
        'sort_direction',
        'sort_order',
        'page',
        'per_page',
    ];

    private const FILTERABLE_FIELDS = [
        'status',
        'is_system',
        'is_assignable',
        'permission_id',
        'user_id',
    ];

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

    public function __construct(
        private RoleRepositoryInterface $roleRepository
    ) {}

    public function execute(array|IndexRoleData $criteria = []): LengthAwarePaginator
    {
        if ($criteria instanceof IndexRoleData) {
            $criteria = [
                'search' => $criteria->search,
                ...$criteria->filters,
                'sort_by' => $criteria->sortBy,
                'sort_direction' => $criteria->sortDirection,
                'page' => $criteria->page,
                'per_page' => $criteria->perPage,
            ];
        }

        return $this->roleRepository->paginate(
            criteria: [
                'search' => $this->normalizeSearch($criteria['search'] ?? null),
                'filters' => $this->normalizeFilters($criteria),
                'sort' => $this->normalizeSort($criteria['sort_by'] ?? null, $criteria['sort_order'] ?? $criteria['sort_direction'] ?? null),
            ],
            perPage: $this->normalizePerPage($criteria['per_page'] ?? 15),
            page: $this->normalizePage($criteria['page'] ?? 1),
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

    private function normalizeSort(mixed $sortBy, mixed $sortDirection): array
    {
        $sortBy = is_string($sortBy) ? trim($sortBy) : null;

        if ($sortBy === '' || $sortBy === null || ! in_array($sortBy, self::SORTABLE_FIELDS, true)) {
            return [];
        }

        return [$sortBy => strtolower((string) $sortDirection) === 'asc' ? 'asc' : 'desc'];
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
