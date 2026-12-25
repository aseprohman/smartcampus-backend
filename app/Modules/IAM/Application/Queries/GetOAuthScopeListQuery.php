<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Application\DTO\IndexOAuthScopeData;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthScopes;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final readonly class GetOAuthScopeListQuery
{
    private const SORTABLE_FIELDS = [
        'code',
        'name',
        'status',
        'is_default',
        'is_system',
        'created_at',
        'updated_at',
    ];

    public function execute(array|IndexOAuthScopeData $criteria = []): LengthAwarePaginator
    {
        if ($criteria instanceof IndexOAuthScopeData) {
            $criteria = [
                'search' => $criteria->search,
                ...$criteria->filters,
                'sort_by' => $criteria->sortBy,
                'sort_direction' => $criteria->sortDirection,
                'page' => $criteria->page,
                'per_page' => $criteria->perPage,
            ];
        }

        $query = IamOauthScopes::query();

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

        foreach (['is_default', 'is_system'] as $field) {
            if (array_key_exists($field, $criteria)) {
                $value = filter_var($criteria[$field], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

                if ($value !== null) {
                    $query->where($field, $value);
                }
            }
        }

        $sortBy = (string) ($criteria['sort_by'] ?? 'code');
        if (! in_array($sortBy, self::SORTABLE_FIELDS, true)) {
            $sortBy = 'code';
        }

        $sortDirection = strtolower((string) ($criteria['sort_direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sortBy, $sortDirection)->paginate(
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
