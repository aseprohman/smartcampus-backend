<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Application\DTO\IndexAccessScopeTypeData;
use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final readonly class GetAccessScopeTypeListQuery
{
    private const SORTABLE_FIELDS = [
        'code',
        'name',
        'status',
        'is_system',
        'sort_order',
        'created_at',
        'updated_at',
    ];

    public function execute(array|IndexAccessScopeTypeData $criteria = []): LengthAwarePaginator
    {
        if ($criteria instanceof IndexAccessScopeTypeData) {
            $criteria = [
                'search' => $criteria->search,
                ...$criteria->filters,
                'sort_by' => $criteria->sortBy,
                'sort_direction' => $criteria->sortDirection,
                'page' => $criteria->page,
                'per_page' => $criteria->perPage,
            ];
        }

        $query = IamAccessScopeTypes::query();

        $search = trim((string) ($criteria['search'] ?? ''));
        if ($search !== '') {
            $term = '%' . $search . '%';
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('code', 'ilike', $term)
                    ->orWhere('name', 'ilike', $term)
                    ->orWhere('description', 'ilike', $term);
            });
        }

        if (! empty($criteria['status'])) {
            $query->where('status', (string) $criteria['status']);
        }

        if (array_key_exists('is_system', $criteria)) {
            $isSystem = filter_var($criteria['is_system'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

            if ($isSystem !== null) {
                $query->where('is_system', $isSystem);
            }
        }

        $sortBy = (string) ($criteria['sort_by'] ?? 'sort_order');
        if (! in_array($sortBy, self::SORTABLE_FIELDS, true)) {
            $sortBy = 'sort_order';
        }

        $sortDirection = strtolower((string) ($criteria['sort_direction'] ?? 'asc')) === 'desc'
            ? 'desc'
            : 'asc';

        return $query
            ->orderBy($sortBy, $sortDirection)
            ->paginate(
                $this->normalizePerPage($criteria['per_page'] ?? 15),
                ['*'],
                'page',
                $this->normalizePage($criteria['page'] ?? 1),
            );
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
