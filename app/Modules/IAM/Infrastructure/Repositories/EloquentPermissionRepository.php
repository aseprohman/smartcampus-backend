<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\IAM\Domain\Contracts\PermissionRepositoryInterface;
use App\Modules\IAM\Domain\Support\PermissionSortCatalog;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator as EloquentPaginator;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Arr;

class EloquentPermissionRepository implements PermissionRepositoryInterface
{
    private const DEFAULT_SORT = ['created_at' => 'desc'];
    private const TABLE = 'iam_permissions';
    private const FILTERABLE_COLUMNS = [
        'status',
        'is_system',
        'is_assignable',
    ];
    private const TEXT_SEARCH_COLUMNS = [
        'name',
        'description',
    ];

    private const RESOURCE_RELATIONS = [
        'roles',
        'users',
        'routePermissions.route',
        'systemModule',
        'systemFeature',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function findById(string $id): ?Model
    {
        $activePermissionCodes = $this->activePermissionCodes();

        $permission = IamPermissions::query()
            ->whereKey($id)
            ->with(self::RESOURCE_RELATIONS)
            ->first();

        if (! $permission instanceof IamPermissions) {
            return null;
        }

        if (! $this->isVisiblePermission($permission, $activePermissionCodes)) {
            return null;
        }

        return $permission;
    }

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $activePermissionCodes = $this->activePermissionCodes();
        $query = IamPermissions::query()->with(self::RESOURCE_RELATIONS);

        $this->applySearch($query, Arr::get($criteria, 'search'));
        $this->applyFilters($query, (array) Arr::get($criteria, 'filters', []));
        $this->applySort($query, Arr::get($criteria, 'sort'));

        $permissions = $query->get();

        $permissions = $permissions->filter(
            fn (IamPermissions $permission): bool => $this->isVisiblePermission($permission, $activePermissionCodes)
        );

        $page = max((int) ($page ?? 1), 1);
        $perPage = max($perPage, 1);
        $total = $permissions->count();
        $items = $permissions->slice(($page - 1) * $perPage, $perPage)->values();

        return new EloquentPaginator($items, $total, $perPage, $page, [
            'path' => request()?->url() ?? url()->current(),
            'pageName' => 'page',
        ]);
    }

    private function applySearch(Builder $query, mixed $search): void
    {
        $search = trim((string) $search);

        if ($search === '') {
            return;
        }

        $term = '%'.$search.'%';
        $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $moduleExpression = $this->virtualColumnExpression('module');
        $categoryExpression = $this->virtualColumnExpression('category');
        $routePermissionCodeExists = $this->tableColumnExists('iam_routes', 'permission_code');
        $routeNameExists = $this->tableColumnExists('iam_routes', 'route_name');
        $routeUriPatternExists = $this->tableColumnExists('iam_routes', 'uri_pattern');

        $query->where(function (Builder $builder) use (
            $search,
            $term,
            $operator,
            $moduleExpression,
            $categoryExpression,
            $routePermissionCodeExists,
            $routeNameExists,
            $routeUriPatternExists,
        ): void {
            $this->searchApplier->apply(
                $builder,
                search: $search,
                filters: [],
                filterableColumns: [],
                textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            );

            $builder
                ->orWhereHas('systemModule', function (Builder $systemModuleQuery) use ($operator, $term): void {
                    $systemModuleQuery->where('module', $operator, $term)
                        ->orWhere('namespace', $operator, $term);
                })
                ->orWhereHas('systemFeature', function (Builder $systemFeatureQuery) use ($operator, $term): void {
                    $systemFeatureQuery->where('features_folder', $operator, $term)
                        ->orWhere('namespace', $operator, $term);
                })
                ->orWhereHas('routePermissions.route', function (Builder $routeQuery) use (
                    $operator,
                    $term,
                    $routePermissionCodeExists,
                    $routeNameExists,
                    $routeUriPatternExists,
                ): void {
                    $hasCondition = false;

                    if ($routePermissionCodeExists) {
                        $routeQuery->where('permission_code', $operator, $term);
                        $hasCondition = true;
                    }

                    if ($routeNameExists) {
                        $method = $hasCondition ? 'orWhere' : 'where';
                        $routeQuery->{$method}('route_name', $operator, $term);
                        $hasCondition = true;
                    }

                    if ($routeUriPatternExists) {
                        $method = $hasCondition ? 'orWhere' : 'where';
                        $routeQuery->{$method}('uri_pattern', $operator, $term);
                    }
                });

            if ($moduleExpression !== null) {
                $builder->orWhereRaw($moduleExpression.' '.$operator.' ?', [$term]);
            }

            if ($categoryExpression !== null) {
                $builder->orWhereRaw($categoryExpression.' '.$operator.' ?', [$term]);
            }
        });
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        $this->searchApplier->apply(
            $query,
            search: null,
            filters: $filters,
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: [],
        );

        if (array_key_exists('module', $filters)) {
            $this->applyVirtualStringFilter($query, 'module', $filters['module']);
        }

        if (array_key_exists('category', $filters)) {
            $this->applyVirtualStringFilter($query, 'category', $filters['category']);
        }

        if (array_key_exists('role_id', $filters)) {
            $this->applyRelationKeyFilter($query, 'roles', $filters['role_id']);
        }

        if (array_key_exists('user_id', $filters)) {
            $this->applyRelationKeyFilter($query, 'users', $filters['user_id']);
        }

        if (array_key_exists('id_system_modules', $filters)) {
            $this->applySystemRelationFilter($query, 'systemModule', $filters['id_system_modules']);
        }

        if (array_key_exists('id_system_features', $filters)) {
            $this->applySystemRelationFilter($query, 'systemFeature', $filters['id_system_features']);
        }
    }

    private function applySort(Builder $query, mixed $sort): void
    {
        $sort = $this->sortApplier->normalizeSort($sort);
        $relationSorts = [];
        $manualSorts = [];

        if ($sort === []) {
            $sort = self::DEFAULT_SORT;
        }

        foreach ($sort as $column => $direction) {
            if (in_array($column, ['module', 'category'], true)) {
                $manualSorts[$column] = $direction;
                continue;
            }

            $relationSorts[$column] = $direction;
        }

        $this->sortApplier->apply(
            $query,
            sort: $relationSorts,
            sortableMap: PermissionSortCatalog::sortableMap(),
            defaultSort: [],
        );

        foreach ($manualSorts as $column => $direction) {
            $expression = $this->virtualColumnExpression($column);

            if ($expression !== null) {
                $query->orderByRaw($expression.' '.$this->sortApplier->normalizeDirection($direction));
            }
        }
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

    private function applySystemRelationFilter(Builder $query, string $relation, mixed $value): void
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

    private function applyVirtualStringFilter(Builder $query, string $column, mixed $value): void
    {
        $expression = $this->virtualColumnExpression($column);

        if ($expression === null) {
            return;
        }

        if (is_array($value)) {
            $values = array_values(array_filter(
                array_map(static fn (mixed $item): string => trim((string) $item), $value),
                static fn (string $item): bool => $item !== ''
            ));

            if ($values !== []) {
                $placeholders = implode(', ', array_fill(0, count($values), '?'));
                $query->whereRaw($expression.' in ('.$placeholders.')', $values);
            }

            return;
        }

        $normalized = trim((string) $value);

        if ($normalized !== '') {
            $query->whereRaw($expression.' = ?', [$normalized]);
        }
    }

    private function isVisiblePermission(IamPermissions $permission, array $activePermissionCodes): bool
    {
        if ((bool) ($permission->is_generated ?? false)) {
            return true;
        }

        if (data_get($permission->metadata, 'source') === 'manual') {
            return true;
        }

        if ($activePermissionCodes === []) {
            return false;
        }

        $permissionCodes = $permission->routeCodes();

        if ($permissionCodes === []) {
            return false;
        }

        return array_intersect($activePermissionCodes, $permissionCodes) !== [];
    }

    /**
     * @return array<int, string>
     */
    private function activePermissionCodes(): array
    {
        try {
            /** @var Router $router */
            $router = app(Router::class);
        } catch (BindingResolutionException) {
            return [];
        }

        $publicRoutes = array_values((array) config('iam.public_route_names', []));
        $codes = [];

        foreach ($router->getRoutes() as $route) {
            if (! $route instanceof Route) {
                continue;
            }

            $name = trim((string) $route->getName());

            if ($name !== '' && in_array($name, $publicRoutes, true)) {
                continue;
            }

            $permissionMiddleware = collect($route->gatherMiddleware())
                ->first(static fn (string $middleware): bool => str_starts_with($middleware, 'permission:'));

            if (! is_string($permissionMiddleware)) {
                continue;
            }

            $code = strtolower(trim(substr($permissionMiddleware, strlen('permission:'))));

            if ($code !== '') {
                $codes[] = $code;
            }
        }

        return array_values(array_unique($codes));
    }

    private function virtualColumnExpression(string $column): ?string
    {
        return match ($column) {
            'module' => $this->moduleExpression(),
            'category' => $this->categoryExpression(),
            default => $this->columnExists($column) ? self::TABLE.'.'.$column : null,
        };
    }

    private function moduleExpression(): string
    {
        $parts = [
            '(select sm.module from system_modules sm where sm.id = '.self::TABLE.'.id_system_modules limit 1)',
        ];

        if ($this->columnExists('module')) {
            $parts[] = 'nullif('.self::TABLE.'.module, \'\')';
        }

        $parts[] = 'nullif('.self::TABLE.'.metadata->>\'legacy_module\', \'\')';

        return 'coalesce('.implode(', ', $parts).')';
    }

    private function categoryExpression(): string
    {
        $parts = [
            '(select sf.features_folder from system_features sf where sf.id = '.self::TABLE.'.id_system_features limit 1)',
        ];

        if ($this->columnExists('category')) {
            $parts[] = 'nullif('.self::TABLE.'.category, \'\')';
        }

        $parts[] = 'nullif('.self::TABLE.'.metadata->>\'legacy_category\', \'\')';

        return 'coalesce('.implode(', ', $parts).')';
    }

    private function columnExists(string $column): bool
    {
        return $this->tableColumnExists(self::TABLE, $column);
    }

    private function tableColumnExists(string $table, string $column): bool
    {
        static $cache = [];

        $cacheKey = $table.'.'.$column;

        if (! array_key_exists($cacheKey, $cache)) {
            $cache[$cacheKey] = Schema::hasColumn($table, $column);
        }

        return $cache[$cacheKey];
    }
}
