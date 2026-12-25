<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Modules\IAM\Domain\Contracts\IamRoutesPermissionsRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class EloquentIamRoutesPermissionsRepository implements IamRoutesPermissionsRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const ALLOWED_SORTS = [
        'id' => 'iam_routes_permissions.id',
        'id_iam_routes' => 'iam_routes_permissions.id_iam_routes',
        'id_iam_permissions' => 'iam_routes_permissions.id_iam_permissions',
        'method' => 'iam_routes.method',
        'uri_pattern' => 'iam_routes.uri_pattern',
        'permission_code' => 'iam_routes.permission_code',
        'created_at' => 'iam_routes_permissions.created_at',
        'updated_at' => 'iam_routes_permissions.updated_at',
    ];

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        //die('')
        $query = IamRoutesPermissions::query()
            ->select('iam_routes_permissions.*', 'iam_permissions.name as permission_name')
            ->leftJoin('iam_routes', 'iam_routes.id', '=', 'iam_routes_permissions.id_iam_routes')
            ->leftJoin('iam_permissions', 'iam_permissions.id', '=', 'iam_routes_permissions.id_iam_permissions')
            ->with(['route', 'permission']);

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
            $builder
                ->where('iam_routes.method', 'ilike', $term)
                ->orWhere('iam_routes.uri_pattern', 'ilike', $term)
                ->orWhere('iam_routes.permission_code', 'ilike', $term)
                ->orWhere('iam_permissions.name', 'ilike', $term);
        });
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters === []) {
            return;
        }

        if (array_key_exists('id_iam_routes', $filters)) {
            $this->applyFilterValue($query, 'iam_routes_permissions.id_iam_routes', $filters['id_iam_routes']);
        }

        if (array_key_exists('id_iam_permissions', $filters)) {
            $this->applyFilterValue($query, 'iam_routes_permissions.id_iam_permissions', $filters['id_iam_permissions']);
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

    private function applyFilterValue(Builder $query, string $column, mixed $value): void
    {
        if (is_array($value)) {
            if (array_key_exists('search', $value) && $value['search'] !== null && $value['search'] !== '') {
                $query->where($column, $value['search']);

                return;
            }

            $from = $value['from'] ?? null;
            $to = $value['to'] ?? null;

            if ($from !== null && $from !== '') {
                $query->where($column, '>=', $from);
            }

            if ($to !== null && $to !== '') {
                $query->where($column, '<=', $to);
            }

            if ($from !== null || $to !== null) {
                return;
            }

            $values = array_values(array_filter($value, static fn (mixed $item): bool => $item !== null && $item !== ''));

            if ($values !== []) {
                $query->whereIn($column, $values);
            }

            return;
        }

        if ($value !== null && $value !== '') {
            $query->where($column, $value);
        }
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
