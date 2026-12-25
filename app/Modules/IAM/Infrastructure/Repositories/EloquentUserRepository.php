<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Modules\IAM\Domain\Contracts\UserRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EloquentUserRepository implements UserRepositoryInterface
{
    private const DEFAULT_SORT = ['created_at' => 'desc'];

    private const ALLOWED_SORTS = [
        'username' => 'username',
        'email' => 'email',
        'status' => 'status',
        'user_type' => 'user_type',
        'is_system' => 'is_system',
        'is_assignable' => 'is_assignable',
        'last_login_at' => 'last_login_at',
        'locked_at' => 'locked_at',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
    ];

    public function findById(string $id): ?Model
    {
        return IamUsers::query()
            ->with(['profile', 'mapping', 'roles', 'directPermissions', 'accessScopes'])
            ->find($id);
    }

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = IamUsers::query()->with(['profile', 'mapping', 'roles']);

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

        $term = '%'.$search.'%';

        $query->where(function (Builder $builder) use ($term): void {
            $builder->where('username', 'ilike', $term)
                ->orWhere('email', 'ilike', $term)
                ->orWhereHas('profile', function (Builder $profileQuery) use ($term): void {
                    $profileQuery->where('full_name', 'ilike', $term)
                        ->orWhere('first_name', 'ilike', $term)
                        ->orWhere('last_name', 'ilike', $term);
                });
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

        if (array_key_exists('user_type', $filters)) {
            $this->applyWhereInOrEquals($query, 'user_type', $filters['user_type']);
        }

        if (array_key_exists('is_system', $filters)) {
            $this->applyBooleanFilter($query, 'is_system', $filters['is_system']);
        }

        if (array_key_exists('is_assignable', $filters)) {
            $this->applyBooleanFilter($query, 'is_assignable', $filters['is_assignable']);
        }

        if (array_key_exists('locked', $filters)) {
            $this->applyLockedFilter($query, $filters['locked']);
        }

        if (array_key_exists('active', $filters)) {
            $this->applyActiveFilter($query, $filters['active']);
        }

        if (array_key_exists('human', $filters)) {
            $this->applyHumanFilter($query, $filters['human']);
        }

        if (array_key_exists('role_id', $filters)) {
            $this->applyRelationKeyFilter($query, 'roles', $filters['role_id']);
        }

        if (array_key_exists('permission_id', $filters)) {
            $this->applyRelationKeyFilter($query, 'directPermissions', $filters['permission_id']);
        }

        if (array_key_exists('has_profile', $filters)) {
            $this->applyHasProfileFilter($query, $filters['has_profile']);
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

    private function applyLockedFilter(Builder $query, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $locked = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? (bool) $value;

        if ($locked) {
            $query->locked();

            return;
        }

        $query->whereNull('locked_at');
    }

    private function applyActiveFilter(Builder $query, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $enabled = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? (bool) $value;

        if ($enabled) {
            $query->active();

            return;
        }

        $query->where('status', '!=', 'active');
    }

    private function applyHumanFilter(Builder $query, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $enabled = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? (bool) $value;

        if ($enabled) {
            $query->human();

            return;
        }

        $query->where('user_type', '!=', 'user');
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

    private function applyHasProfileFilter(Builder $query, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $enabled = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? (bool) $value;

        $enabled ? $query->whereHas('profile') : $query->whereDoesntHave('profile');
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
