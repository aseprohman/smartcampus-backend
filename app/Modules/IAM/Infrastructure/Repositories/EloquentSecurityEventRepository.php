<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Modules\IAM\Domain\Contracts\SecurityEventRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamSecurityEvents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

final class EloquentSecurityEventRepository implements SecurityEventRepositoryInterface
{
    private const SEARCHABLE_COLUMNS = [
        'event_id',
        'correlation_id',
        'actor_id',
        'actor_type',
        'entity_type',
        'entity_id',
        'event_type',
        'action',
        'status',
        'summary',
        'message',
        'ip_address',
        'user_agent',
    ];

    private const FILTERABLE_COLUMNS = [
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
    ];

    private const SORTABLE_COLUMNS = [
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

    public function search(
        ?string $search = null,
        array $filters = [],
        ?string $sortBy = null,
        string $sortDirection = 'desc',
        int $page = 1,
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = IamSecurityEvents::query();

        $this->applySearch($query, $search);
        $this->applyFilters($query, $filters);
        $this->applySort($query, $sortBy, $sortDirection);

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    private function applySearch(Builder $query, ?string $search): void
    {
        $search = trim((string) $search);

        if ($search === '') {
            return;
        }

        $pattern = '%'.strtolower($search).'%';

        $query->where(function (Builder $query) use ($pattern): void {
            foreach (self::SEARCHABLE_COLUMNS as $column) {
                $query->orWhereRaw('LOWER(CAST('.$column.' AS TEXT)) LIKE ?', [$pattern]);
            }
        });
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        foreach (array_intersect_key($filters, array_flip(self::FILTERABLE_COLUMNS)) as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where($column, $value);
        }

        $occurredFrom = $filters['occurred_from'] ?? null;
        if ($occurredFrom !== null && $occurredFrom !== '') {
            $query->whereDate('occurred_at', '>=', $occurredFrom);
        }

        $occurredUntil = $filters['occurred_until'] ?? null;
        if ($occurredUntil !== null && $occurredUntil !== '') {
            $query->whereDate('occurred_at', '<=', $occurredUntil);
        }

        $createdFrom = $filters['created_from'] ?? null;
        if ($createdFrom !== null && $createdFrom !== '') {
            $query->whereDate('created_at', '>=', $createdFrom);
        }

        $createdUntil = $filters['created_until'] ?? null;
        if ($createdUntil !== null && $createdUntil !== '') {
            $query->whereDate('created_at', '<=', $createdUntil);
        }
    }

    private function applySort(Builder $query, ?string $sortBy, string $sortDirection): void
    {
        $column = in_array($sortBy, self::SORTABLE_COLUMNS, true) ? $sortBy : 'occurred_at';
        $direction = strtolower($sortDirection) === 'asc' ? 'asc' : 'desc';

        $query->orderBy($column, $direction);
    }
}
