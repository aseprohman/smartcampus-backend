<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Modules\IAM\Domain\Contracts\RoutePermissionRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator as EloquentPaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

final class EloquentRoutePermissionRepository implements RoutePermissionRepositoryInterface
{
    private const SEARCHABLE_COLUMNS = [
        'method',
        'uri_pattern',
        'route_name',
        'module',
        'permission_code',
    ];

    private const SORT_ALLOWLIST = [
        'method',
        'uri_pattern',
        'route_name',
        'module',
        'permission_code',
        'id_iam_permissions',
        'id_iam_routes',
        'created_at',
        'updated_at',
    ];

    public function findById(string $id): ?IamRoutesPermissions
    {
        return IamRoutesPermissions::query()->with(['permissionGroup', 'route'])->find($id);
    }

    public function findByMethodAndUriPattern(string $method, string $uriPattern): ?IamRoutesPermissions
    {
        return IamRoutesPermissions::query()
            ->with(['permissionGroup', 'route'])
            ->whereHas('route', function ($query) use ($method, $uriPattern): void {
                $query->where('method', strtoupper($method))
                    ->where('uri_pattern', $uriPattern);
            })
            ->first();
    }

    public function findByPermissionCode(string $permissionCode): Collection
    {
        $permissionCode = Str::lower(trim($permissionCode));

        return $this->catalog()
            ->filter(fn (IamRoutesPermissions $routePermission): bool => $this->normalizePermissionCode($routePermission->permission_code) === $permissionCode)
            ->values();
    }

    public function paginate(array $criteria = [], int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $rows = $this->catalog();
        $rows = $this->applyCriteria($rows, $criteria);

        $page = max($page, 1);
        $perPage = max($perPage, 1);
        $total = $rows->count();
        $items = $rows->slice(($page - 1) * $perPage, $perPage)->values();

        return new EloquentPaginator($items, $total, $perPage, $page, [
            'path' => request()?->url() ?? url()->current(),
            'pageName' => 'page',
        ]);
    }

    private function catalog(): Collection
    {
        return IamRoutesPermissions::query()
            ->with(['permissionGroup', 'route'])
            ->get();
    }

    private function applyCriteria(Collection $rows, array $criteria): Collection
    {
        $search = trim((string) ($criteria['search'] ?? ''));

        if ($search !== '') {
            $rows = $rows->filter(function (IamRoutesPermissions $routePermission) use ($search): bool {
                $term = Str::lower($search);

                foreach (self::SEARCHABLE_COLUMNS as $column) {
                    $value = match ($column) {
                        'method' => $routePermission->method,
                        'uri_pattern' => $routePermission->uri_pattern,
                        'route_name' => $routePermission->route_name,
                        'module' => $routePermission->module,
                        'permission_code' => $routePermission->permission_code,
                        default => null,
                    };

                    if (is_string($value) && Str::contains(Str::lower($value), $term)) {
                        return true;
                    }
                }

                return false;
            });
        }

        if (! empty($criteria['method'])) {
            $method = strtoupper((string) $criteria['method']);
            $rows = $rows->filter(fn (IamRoutesPermissions $routePermission): bool => strtoupper((string) $routePermission->method) === $method);
        }

        if (! empty($criteria['uri_pattern'])) {
            $uriPattern = trim((string) $criteria['uri_pattern']);
            $rows = $rows->filter(fn (IamRoutesPermissions $routePermission): bool => trim((string) $routePermission->uri_pattern) === $uriPattern);
        }

        if (! empty($criteria['permission_code'])) {
            $permissionCode = $this->normalizePermissionCode((string) $criteria['permission_code']);
            $rows = $rows->filter(fn (IamRoutesPermissions $routePermission): bool => $this->normalizePermissionCode($routePermission->permission_code) === $permissionCode);
        }

        if (! empty($criteria['permission_id'])) {
            $permissionId = (string) $criteria['permission_id'];
            $rows = $rows->filter(fn (IamRoutesPermissions $routePermission): bool => (string) $routePermission->id_iam_permissions === $permissionId);
        }

        $sortBy = $this->resolveSortColumn($criteria['sort_by'] ?? null, 'method');
        $sortDirection = $this->resolveSortDirection($criteria['sort_direction'] ?? null);

        return $this->sortRows($rows, $sortBy, $sortDirection);
    }

    private function sortRows(Collection $rows, string $sortBy, string $sortDirection): Collection
    {
        if (! in_array($sortBy, self::SORT_ALLOWLIST, true)) {
            $sortBy = 'method';
        }

        $sorted = $rows->sort(function (IamRoutesPermissions $left, IamRoutesPermissions $right) use ($sortBy, $sortDirection): int {
            $leftValue = $this->sortValue($left, $sortBy);
            $rightValue = $this->sortValue($right, $sortBy);

            $comparison = strcmp($leftValue, $rightValue);

            return $sortDirection === 'desc' ? -$comparison : $comparison;
        });

        return $sorted->values();
    }

    private function sortValue(IamRoutesPermissions $routePermission, string $sortBy): string
    {
        return match ($sortBy) {
            'method' => strtoupper((string) $routePermission->method),
            'uri_pattern' => (string) $routePermission->uri_pattern,
            'route_name' => (string) $routePermission->route_name,
            'module' => (string) $routePermission->module,
            'permission_code' => (string) $routePermission->permission_code,
            'id_iam_permissions' => (string) $routePermission->id_iam_permissions,
            'id_iam_routes' => (string) $routePermission->id_iam_routes,
            'created_at' => (string) $routePermission->created_at,
            'updated_at' => (string) $routePermission->updated_at,
            default => (string) $routePermission->method,
        };
    }

    private function resolveSortColumn(mixed $value, string $default): string
    {
        $candidate = is_string($value) ? trim($value) : $default;

        return $candidate !== '' && in_array($candidate, self::SORT_ALLOWLIST, true) ? $candidate : $default;
    }

    private function resolveSortDirection(mixed $value): string
    {
        return strtolower((string) $value) === 'desc' ? 'desc' : 'asc';
    }

    private function normalizePermissionCode(mixed $value): string
    {
        return Str::lower(trim((string) $value));
    }
}
