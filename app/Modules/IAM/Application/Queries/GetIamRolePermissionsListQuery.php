<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Application\DTO\IndexRolePermissionData;
use App\Modules\IAM\Domain\Contracts\IamRolePermissionsRepositoryInterface;
use App\Modules\IAM\Domain\Support\RolePermissionSortCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetIamRolePermissionsListQuery
{
    private const FILTERABLE_FIELDS = [
        'id_iam_roles',
        'id_iam_permissions',
    ];

    public function __construct(
        private IamRolePermissionsRepositoryInterface $repository,
    ) {}

    public function execute(IndexRolePermissionData $criteria): LengthAwarePaginator
    {
        return $this->repository->paginate(
            criteria: [
                'search' => $this->normalizeSearch($criteria->search),
                'filters' => $this->normalizeFilters($criteria->filters),
                'sort' => $this->normalizeSort($criteria->sortBy, $criteria->sortDirection),
            ],
            perPage: $this->normalizePerPage($criteria->perPage),
            page: $this->normalizePage($criteria->page),
        );
    }

    private function normalizeSearch(?string $search): ?string
    {
        $search = trim((string) $search);

        return $search === '' ? null : $search;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function normalizeFilters(array $filters): array
    {
        $normalized = [];

        foreach ($filters as $key => $value) {
            if (! in_array($key, self::FILTERABLE_FIELDS, true) || $value === null || $value === '') {
                continue;
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    /**
     * @return array<string, string>
     */
    private function normalizeSort(?string $sortBy, ?string $sortDirection): array
    {
        $sortBy = is_string($sortBy) ? trim($sortBy) : null;

        if ($sortBy === '' || $sortBy === null || ! in_array($sortBy, RolePermissionSortCatalog::sortableKeys(), true)) {
            return [];
        }

        return [$sortBy => strtolower((string) $sortDirection) === 'asc' ? 'asc' : 'desc'];
    }

    private function normalizePage(int $page): int
    {
        return max($page, 1);
    }

    private function normalizePerPage(int $perPage): int
    {
        $maxPerPage = (int) config('core.api.max_per_page', 100);

        return min(max($perPage, 1), $maxPerPage);
    }
}
