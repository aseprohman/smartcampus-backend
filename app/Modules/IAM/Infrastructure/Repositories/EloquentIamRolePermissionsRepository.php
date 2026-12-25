<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Modules\IAM\Domain\Contracts\IamRolePermissionsRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

final class EloquentIamRolePermissionsRepository implements IamRolePermissionsRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const ALLOWED_SORTS = [
        'id' => 'iam_role_permissions.id',
        'id_iam_roles' => 'iam_role_permissions.id_iam_roles',
        'id_iam_permissions' => 'iam_role_permissions.id_iam_permissions',
        'role_code' => 'iam_roles.code',
        'role_name' => 'iam_roles.name',
        'permission_name' => 'iam_permissions.name',
        'system_module' => 'system_modules.module',
        'system_feature' => 'system_features.features_folder',
        'created_at' => 'iam_role_permissions.created_at',
        'updated_at' => 'iam_role_permissions.updated_at',
    ];

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = IamRolePermissions::query()
            ->select([
                'iam_role_permissions.*',
                'iam_permissions.name as permission_name',
                'system_modules.id as system_module_id',
                'system_modules.module as system_module_module',
                'system_modules.description as system_module_description',
                'system_modules.namespace as system_module_namespace',
                'system_features.id as system_feature_id',
                'system_features.id_system_modules as system_feature_id_system_modules',
                'system_features.features_folder as system_feature_features_folder',
                'system_features.description as system_feature_description',
                'system_features.namespace as system_feature_namespace',
            ])
            ->leftJoin('iam_roles', 'iam_roles.id', '=', 'iam_role_permissions.id_iam_roles')
            ->leftJoin('iam_permissions', 'iam_permissions.id', '=', 'iam_role_permissions.id_iam_permissions')
            ->leftJoin('system_modules', 'system_modules.id', '=', 'iam_permissions.id_system_modules')
            ->leftJoin('system_features', 'system_features.id', '=', 'iam_permissions.id_system_features')
            ->with(['role', 'permission.systemModule', 'permission.systemFeature', 'permission.routePermissions']);

        $this->applySearch($query, Arr::get($criteria, 'search'));
        $this->applyFilters($query, (array) Arr::get($criteria, 'filters', []));
        $this->applySort($query, Arr::get($criteria, 'sort'));

        return $query->paginate($perPage, ['iam_role_permissions.*'], 'page', $page);
    }

    public function findById(string $id): ?Model
    {
        return IamRolePermissions::query()
            ->with(['role', 'permission.systemModule', 'permission.systemFeature', 'permission.routePermissions'])
            ->find(trim($id));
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
                ->where('iam_roles.code', 'ilike', $term)
                ->orWhere('iam_roles.name', 'ilike', $term)
                ->orWhere('iam_permissions.name', 'ilike', $term)
                ->orWhereHas('permission.routePermissions.route', static function (Builder $routeQuery) use ($term): void {
                    $routeQuery->where('permission_code', 'ilike', $term);
                });
        });
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters === []) {
            return;
        }

        if (array_key_exists('id_iam_roles', $filters)) {
            $this->applyFilterValue($query, 'iam_role_permissions.id_iam_roles', $filters['id_iam_roles']);
        }

        if (array_key_exists('id_iam_permissions', $filters)) {
            $this->applyFilterValue($query, 'iam_role_permissions.id_iam_permissions', $filters['id_iam_permissions']);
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
