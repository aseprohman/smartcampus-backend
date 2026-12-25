<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Modules\IAM\Domain\Contracts\RoleRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

final class EloquentRoleRepository implements RoleRepositoryInterface
{
    private const DEFAULT_SORT = ['created_at' => 'desc'];

    private const ALLOWED_SORTS = [
        'code' => 'code',
        'name' => 'name',
        'status' => 'status',
        'is_system' => 'is_system',
        'is_assignable' => 'is_assignable',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
    ];

    public function findById(string $id): ?Model
    {
        $id = trim($id);

        if ($id === '') {
            return null;
        }

        return IamRoles::query()
            ->with(['permissions', 'users', 'accessScopeTypes'])
            ->find($id);
    }

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = IamRoles::query()->with(['permissions', 'users', 'accessScopeTypes']);

        $this->applySearch($query, Arr::get($criteria, 'search'));
        $this->applyFilters($query, (array) Arr::get($criteria, 'filters', []));
        $this->applySort($query, Arr::get($criteria, 'sort'));

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    private function applySearch(Builder $query, mixed $search): void
    {
        $search = trim((string) $search);

        if ($search === '') {
            return;
        }

        $term = '%' . $search . '%';

        $query->where(function (Builder $builder) use ($term): void {
            $builder->where('code', 'ilike', $term)
                ->orWhere('name', 'ilike', $term)
                ->orWhere('description', 'ilike', $term);
        });
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters === []) {
            return;
        }

        if (array_key_exists('status', $filters)) {
            $this->applyWhereInOrEquals($query, 'status', $filters['status']);
        }

        if (array_key_exists('is_system', $filters)) {
            $this->applyBooleanFilter($query, 'is_system', $filters['is_system']);
        }

        if (array_key_exists('is_assignable', $filters)) {
            $this->applyBooleanFilter($query, 'is_assignable', $filters['is_assignable']);
        }

        if (array_key_exists('permission_id', $filters)) {
            $this->applyRelationKeyFilter($query, 'permissions', $filters['permission_id']);
        }

        if (array_key_exists('user_id', $filters)) {
            $this->applyRelationKeyFilter($query, 'users', $filters['user_id']);
        }
    }

    private function applySort(Builder $query, mixed $sort): void
    {
        $sort = $this->normalizeSort($sort);

        if ($sort === []) {
            $sort = self::DEFAULT_SORT;
        }

        foreach ($sort as $column => $direction) {
            if (! array_key_exists($column, self::ALLOWED_SORTS)) {
                continue;
            }

            $query->orderBy(self::ALLOWED_SORTS[$column], $this->normalizeDirection($direction));
        }
    }

    private function applyWhereInOrEquals(Builder $query, string $column, mixed $value): void
    {
        if (is_array($value)) {
            $values = array_values(array_filter($value, static fn ($item): bool => $item !== null && $item !== ''));

            if ($values !== []) {
                $query->whereIn($column, $values);
            }

            return;
        }

        if ($value !== null && $value !== '') {
            $query->where($column, $value);
        }
    }

    private function applyBooleanFilter(Builder $query, string $column, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $query->where($column, filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? (bool) $value);
    }

    private function applyRelationKeyFilter(Builder $query, string $relation, mixed $value): void
    {
        $values = is_array($value) ? $value : [$value];
        $values = array_values(array_filter($values, static fn ($item): bool => $item !== null && $item !== ''));

        if ($values === []) {
            return;
        }

        $query->whereHas($relation, function (Builder $relationQuery) use ($values): void {
            $relationQuery->whereKey($values);
        });
    }

    /**
     * @return array<string, string>
     */
    private function normalizeSort(mixed $sort): array
    {
        if (is_string($sort)) {
            $sort = trim($sort);

            return $sort === '' ? [] : [$sort => 'asc'];
        }

        if (! is_array($sort)) {
            return [];
        }

        $normalized = [];

        foreach ($sort as $key => $direction) {
            if (is_int($key)) {
                $column = ltrim((string) $direction, '-');
                $normalized[$column] = str_starts_with((string) $direction, '-') ? 'desc' : 'asc';
                continue;
            }

            $normalized[(string) $key] = (string) $direction;
        }

        return $normalized;
    }

    private function normalizeDirection(mixed $direction): string
    {
        return strtolower((string) $direction) === 'desc' ? 'desc' : 'asc';
    }
}
