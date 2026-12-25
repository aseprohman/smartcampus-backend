<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleMenus;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Domain\Contracts\RoutePermissionRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final readonly class PermissionService
{
    private const USER_MAPPING_SNAPSHOT_KEYS = [
        'mahasiswa',
        'dosenstaff',
        'pmbcalon',
    ];

    public function __construct(
        private IamCacheService $cacheService,
        private ScopeAccessService $scopeAccessService,
        private ?RoutePermissionRepositoryInterface $routePermissions = null
    ) {}

    public function evaluate(string $userId, string $permissionCode, array $scopeContext = []): array
    {
        $userId = trim($userId);
        $permissionCode = Str::lower(trim($permissionCode));
        $scopeContext = $scopeContext === [] ? [] : $scopeContext;

        if ($userId === '' || $permissionCode === '') {
            return $this->denied('invalid_input', $userId, $permissionCode, $scopeContext);
        }

        $summary = $this->authorizationSummary($userId);

        return $this->evaluateFromSummary($summary, $userId, $permissionCode, $scopeContext);
    }

    public function evaluateForUser(IamUsers $user, string $permissionCode, array $scopeContext = []): array
    {
        $userId = trim((string) $user->getKey());
        $permissionCode = Str::lower(trim($permissionCode));
        $scopeContext = $scopeContext === [] ? [] : $scopeContext;

        if ($userId === '' || $permissionCode === '') {
            return $this->denied('invalid_input', $userId, $permissionCode, $scopeContext);
        }

        $summary = $this->authorizationSummaryForUser($user);

        return $this->evaluateFromSummary($summary, $userId, $permissionCode, $scopeContext);
    }

    public function allows(string $userId, string $permissionCode, array $scopeContext = []): bool
    {
        return (bool) ($this->evaluate($userId, $permissionCode, $scopeContext)['allowed'] ?? false);
    }

    public function allowsForUser(IamUsers $user, string $permissionCode, array $scopeContext = []): bool
    {
        return (bool) ($this->evaluateForUser($user, $permissionCode, $scopeContext)['allowed'] ?? false);
    }

    /**
     * Warm permission cache for a user immediately after authentication succeeds.
     *
     * @return array{warmed:int, permission_codes:array<int, string>}
     */
    public function warmUserPermissionCache(string $userId): array
    {
        $userId = trim($userId);

        if ($userId === '') {
            return [
                'warmed' => 0,
                'permission_codes' => [],
            ];
        }

        $snapshot = $this->userLoginSnapshot($userId);
        $permissionCodes = $this->normalizePermissionCodes(collect($snapshot['permissions'] ?? []));

        return [
            'warmed' => count($permissionCodes),
            'permission_codes' => $permissionCodes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function authorizationSummary(string $userId): array
    {
        return $this->userLoginSnapshot($userId)['summary'] ?? $this->emptyAuthorizationSummary();
    }

    /**
     * @return array<string, mixed>
     */
    public function authorizationSummaryForUser(IamUsers $user): array
    {
        return $this->userLoginSnapshotForUser($user)['summary'] ?? $this->emptyAuthorizationSummary();
    }

    /**
     * @return array<string, mixed>
     */
    public function userLoginSnapshot(string $userId): array
    {
        $userId = trim($userId);

        if ($userId === '') {
            return $this->emptyUserLoginSnapshot();
        }

        $user = IamUsers::query()
            ->with(['profile', 'mapping', 'accessScopes.accessScopeType'])
            ->find($userId);

        if (! $user instanceof IamUsers) {
            return $this->emptyUserLoginSnapshot();
        }

        return $this->userLoginSnapshotForUser($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function userLoginSnapshotForUser(IamUsers $user): array
    {
        $uid = trim((string) $user->uid);

        if ($uid === '') {
            return $this->buildUserLoginSnapshot($user);
        }

        $user->loadMissing(['profile', 'mapping', 'accessScopes.accessScopeType']);

        $snapshot = $this->cacheService->rememberUserLoginSnapshot(
            $uid,
            fn (): array => $this->buildUserLoginSnapshot($user)
        );

        if ($this->hasUserMappingSnapshotKeys($snapshot)) {
            return $snapshot;
        }

        $this->cacheService->forgetUserLoginSnapshot($uid);

        return $this->cacheService->rememberUserLoginSnapshot(
            $uid,
            fn (): array => $this->buildUserLoginSnapshot($user)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function evaluateFromSummary(array $summary, string $userId, string $permissionCode, array $scopeContext): array
    {
        $permissionId = $this->permissionIdFromSummary($summary, $permissionCode);

        if ($permissionId === null) {
            if (! $this->permissionExists($permissionCode)) {
                return $this->denied('permission_missing', $userId, $permissionCode, $scopeContext);
            }

            return $this->denied('role_permission_missing', $userId, $permissionCode, $scopeContext);
        }

        if (array_key_exists($permissionCode, $summary['direct_denies'] ?? [])) {
            return $this->directDecision(
                source: 'direct_deny',
                allowed: false,
                userId: $userId,
                permissionId: $permissionId,
                permissionCode: $permissionCode,
                scopeContext: $scopeContext,
                directPermission: $summary['direct_denies'][$permissionCode],
            );
        }

        if (array_key_exists($permissionCode, $summary['direct_allows'] ?? [])) {
            return $this->directDecision(
                source: 'direct_allow',
                allowed: true,
                userId: $userId,
                permissionId: $permissionId,
                permissionCode: $permissionCode,
                scopeContext: $scopeContext,
                directPermission: $summary['direct_allows'][$permissionCode],
            );
        }

        $grantingRoleIds = $this->normalizeRoleIds($summary['permission_role_ids'][$permissionCode] ?? []);

        if ($grantingRoleIds === []) {
            return $this->denied('role_permission_missing', $userId, $permissionCode, $scopeContext);
        }

        $scopeEvaluation = $this->scopeAccessService->evaluate($userId, $grantingRoleIds, $scopeContext);

        if (! ($scopeEvaluation['allowed'] ?? false)) {
            return $this->roleDecision(
                'scope_denied',
                false,
                $userId,
                $permissionId,
                $permissionCode,
                $grantingRoleIds,
                $scopeContext,
                [
                    'scope' => $scopeEvaluation,
                ]
            );
        }

        return $this->roleDecision(
            'role_permission',
            true,
            $userId,
            $permissionId,
            $permissionCode,
            $grantingRoleIds,
            $scopeContext,
            [
                'scope' => $scopeEvaluation,
                'active_role_ids' => $this->normalizeRoleIds($summary['role_ids'] ?? []),
            ]
        );
    }

    private function denied(string $reason, string $userId, string $permissionCode, array $scopeContext): array
    {
        return [
            'allowed' => false,
            'reason' => $reason,
            'source' => 'denied',
            'user_id' => $userId,
            'permission_code' => $permissionCode,
            'permission_id' => null,
            'role_ids' => [],
            'scope' => [
                'allowed' => false,
                'reason' => $reason,
                'context' => $scopeContext,
            ],
        ];
    }

    private function roleDecision(
        string $source,
        bool $allowed,
        string $userId,
        string $permissionId,
        string $permissionCode,
        array $roleIds,
        array $scopeContext,
        array $extra = []
    ): array {
        $payload = [
            'allowed' => $allowed,
            'reason' => $source,
            'source' => $source,
            'user_id' => $userId,
            'permission_id' => $permissionId,
            'permission_code' => $permissionCode,
            'role_ids' => array_values($roleIds),
            'scope' => [
                'allowed' => $extra['scope']['allowed'] ?? true,
                'reason' => $extra['scope']['reason'] ?? $source,
                'context' => $scopeContext,
            ],
        ];

        if (isset($extra['scope'])) {
            $payload['scope']['required_scope_types'] = $extra['scope']['required_scope_types'] ?? [];
            $payload['scope']['matched_scope_types'] = $extra['scope']['matched_scope_types'] ?? [];
            $payload['scope']['missing_scope_types'] = $extra['scope']['missing_scope_types'] ?? [];
        }

        if (isset($extra['direct_permission'])) {
            $payload['direct_permission'] = $extra['direct_permission'];
        }

        if (isset($extra['active_role_ids'])) {
            $payload['active_role_ids'] = array_values($extra['active_role_ids']);
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $directPermission
     */
    private function directDecision(
        string $source,
        bool $allowed,
        string $userId,
        string $permissionId,
        string $permissionCode,
        array $scopeContext,
        array $directPermission,
    ): array {
        return [
            'allowed' => $allowed,
            'reason' => $source,
            'source' => $source,
            'user_id' => $userId,
            'permission_id' => $permissionId,
            'permission_code' => $permissionCode,
            'role_ids' => [],
            'scope' => [
                'allowed' => $allowed,
                'reason' => $source,
                'context' => $scopeContext,
            ],
            'direct_permission' => $directPermission,
        ];
    }

    private function permissionGrantPayload(?IamUserPermissions $permission): ?array
    {
        if ($permission === null) {
            return null;
        }

        return [
            'id' => (string) $permission->id,
            'user_id' => (string) $permission->id_iam_users,
            'permission_id' => (string) $permission->id_iam_permissions,
            'is_allowed' => (bool) $permission->is_allowed,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAuthorizationSummary(string $userId): array
    {
        $directPermissions = IamUserPermissions::query()
            ->forUser($userId)
            ->with(['permission.routePermissions.route'])
            ->get()
            ->flatMap(function (IamUserPermissions $grant): array {
                $permission = $grant->permission;

                if (! $permission instanceof IamPermissions || ! $permission->isActive()) {
                    return [];
                }

                $codes = $permission->routeCodes();

                return array_map(
                    fn (string $code): array => [
                        'permission_id' => (string) $permission->getKey(),
                        'permission_code' => $code,
                        'grant_id' => (string) $grant->getKey(),
                        'is_allowed' => (bool) $grant->is_allowed,
                        'user_id' => (string) $grant->id_iam_users,
                        'granted_permission_id' => (string) $grant->id_iam_permissions,
                        'route_permission_id' => '',
                    ],
                    $codes
                );
            })
            ->values();

        $roleIds = IamUserRoles::query()
            ->where('id_iam_users', (int) $userId)
            ->pluck('id_iam_roles')
            ->all();

        $activeRoles = IamRoles::query()
            ->active()
            ->whereIn('id', $roleIds)
            ->get(['id', 'code']);

        $activeRoleIds = $activeRoles
            ->pluck('id')
            ->map(static fn (mixed $value): string => trim((string) $value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique()
            ->values()
            ->all();

        $rolePermissionRows = $activeRoleIds === []
            ? collect()
            : IamRolePermissions::query()
                ->whereIn('iam_role_permissions.id_iam_roles', $activeRoleIds)
                ->with(['permission.routePermissions.route'])
                ->get()
                ->flatMap(function (IamRolePermissions $grant): array {
                    $permission = $grant->permission;

                    if (! $permission instanceof IamPermissions || ! $permission->isActive()) {
                        return [];
                    }

                    $codes = $permission->routeCodes();

                    return array_map(
                        fn (string $code): array => [
                            'permission_id' => (string) $permission->getKey(),
                            'permission_code' => $code,
                            'role_id' => (string) $grant->id_iam_roles,
                        ],
                        $codes
                    );
                })
                ->values();

        $directAllows = [];
        $directDenies = [];
        $permissionIds = [];

        foreach ($directPermissions as $permission) {
            $code = Str::lower(trim((string) data_get($permission, 'permission_code')));

            if ($code === '') {
                continue;
            }

            $payload = [
                'id' => (string) data_get($permission, 'grant_id'),
                'user_id' => (string) data_get($permission, 'user_id'),
                'permission_id' => (string) data_get($permission, 'granted_permission_id'),
                'route_permission_id' => (string) data_get($permission, 'route_permission_id', ''),
                'is_allowed' => (bool) data_get($permission, 'is_allowed'),
            ];

            $permissionIds[$code] = (string) data_get($permission, 'permission_id');

            if ((bool) data_get($permission, 'is_allowed')) {
                $directAllows[$code] = $payload;

                continue;
            }

            $directDenies[$code] = $payload;
        }

        $permissionRoleIds = [];

        foreach ($rolePermissionRows as $permission) {
            $code = Str::lower(trim((string) data_get($permission, 'permission_code')));
            $roleId = trim((string) data_get($permission, 'role_id'));

            if ($code === '' || $roleId === '') {
                continue;
            }

            $permissionIds[$code] = (string) data_get($permission, 'permission_id');
            $permissionRoleIds[$code] ??= [];
            $permissionRoleIds[$code][] = $roleId;
        }

        foreach ($permissionRoleIds as $code => $roleIdsByCode) {
            $permissionRoleIds[$code] = $this->normalizeRoleIds($roleIdsByCode);
        }

        $effectivePermissionCodes = array_values(array_unique(array_merge(
            array_keys($directAllows),
            array_keys($permissionRoleIds),
        )));

        $effectivePermissionCodes = array_values(array_filter(
            $effectivePermissionCodes,
            static fn (string $code): bool => ! array_key_exists($code, $directDenies)
        ));

        sort($effectivePermissionCodes);

        $effectivePermissionIds = collect($effectivePermissionCodes)
            ->map(fn (string $code): string => (string) ($permissionIds[$code] ?? ''))
            ->filter(static fn (string $permissionId): bool => $permissionId !== '')
            ->unique()
            ->values()
            ->all();

        return [
            'user_id' => $userId,
            'role_ids' => $activeRoleIds,
            'role_codes' => $activeRoles
                ->pluck('code')
                ->map(static fn (mixed $code): string => Str::lower(trim((string) $code)))
                ->filter(static fn (string $code): bool => $code !== '')
                ->unique()
                ->values()
                ->all(),
            'permission_codes' => $effectivePermissionCodes,
            'permission_ids' => $permissionIds,
            'permission_role_ids' => $permissionRoleIds,
            'direct_allows' => $directAllows,
            'direct_denies' => $directDenies,
            'menus' => $this->buildAuthorizedMenus($effectivePermissionIds),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildUserLoginSnapshot(IamUsers $user): array
    {
        $summary = $this->buildAuthorizationSummary((string) $user->getKey());
        $mapping = $user->mapping;

        return [
            'uid' => (string) $user->uid,
            'user_id' => (string) $user->getKey(),
            'username' => $user->username,
            'profile' => $this->serializeProfile($user),
            'mahasiswa' => $mapping?->id_mahasiswa,
            'dosenstaff' => $mapping?->id_dosen_staff,
            'pmbcalon' => $mapping?->id_pmb_calon,
            'permissions' => array_values($summary['permission_codes'] ?? []),
            'roles' => array_values($summary['role_codes'] ?? []),
            'scopes' => $this->serializeScopes($user),
            'menus' => array_values($summary['menus'] ?? []),
            'summary' => $summary,
            'cached_at' => now()->toISOString(),
        ];
    }

    private function permissionExists(string $permissionCode): bool
    {
        if ($this->routePermissions instanceof RoutePermissionRepositoryInterface) {
            return $this->routePermissions->findByPermissionCode($permissionCode)->isNotEmpty();
        }

        if (! $this->columnExists('iam_routes', 'permission_code')) {
            return false;
        }

        return IamRoutesPermissions::query()
            ->select('iam_routes_permissions.id')
            ->join('iam_routes', 'iam_routes.id', '=', 'iam_routes_permissions.id_iam_routes')
            ->where('iam_routes.permission_code', $permissionCode)
            ->exists();

    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function permissionIdFromSummary(array $summary, string $permissionCode): ?string
    {
        $permissionId = trim((string) ($summary['permission_ids'][$permissionCode] ?? ''));

        return $permissionId === '' ? null : $permissionId;
    }

    /**
     * @param  array<int, mixed>  $roleIds
     * @return array<int, string>
     */
    private function normalizeRoleIds(array $roleIds): array
    {
        return collect($roleIds)
            ->map(static fn (mixed $value): string => trim((string) $value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyAuthorizationSummary(): array
    {
        return [
            'user_id' => null,
            'role_ids' => [],
            'role_codes' => [],
            'permission_codes' => [],
            'permission_ids' => [],
            'permission_role_ids' => [],
            'direct_allows' => [],
            'direct_denies' => [],
            'menus' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyUserLoginSnapshot(): array
    {
        return [
            'uid' => null,
            'user_id' => null,
            'username' => null,
            'profile' => [],
            'mahasiswa' => null,
            'dosenstaff' => null,
            'pmbcalon' => null,
            'permissions' => [],
            'roles' => [],
            'scopes' => [],
            'menus' => [],
            'summary' => $this->emptyAuthorizationSummary(),
            'cached_at' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function hasUserMappingSnapshotKeys(array $snapshot): bool
    {
        foreach (self::USER_MAPPING_SNAPSHOT_KEYS as $key) {
            if (! array_key_exists($key, $snapshot)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeProfile(IamUsers $user): array
    {
        $profile = $user->profile;

        if ($profile === null) {
            return [];
        }

        return [
            'id' => (string) $profile->getKey(),
            'first_name' => $profile->first_name,
            'last_name' => $profile->last_name,
            'full_name' => $profile->full_name,
            'phone' => $profile->phone,
            'locale' => $profile->locale,
            'timezone' => $profile->timezone,
            'bio' => $profile->bio,
            'has_avatar' => filled($profile->avatar_path),
            'metadata' => $profile->metadata ?? [],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function serializeScopes(IamUsers $user): array
    {
        return $user->accessScopes
            ->map(static function (mixed $scope): array {
                return [
                    'id' => $scope->id,
                    'type' => $scope->accessScopeType?->code,
                    'value' => $scope->scope_value,
                    'granted_at' => $scope->granted_at?->toISOString(),
                    'expires_at' => $scope->expires_at?->toISOString(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $permissionIds
     * @return array<int, array<string, mixed>>
     */
    private function buildAuthorizedMenus(array $permissionIds): array
    {
        $permissionIds = collect($permissionIds)
            ->map(static fn (mixed $permissionId): string => trim((string) $permissionId))
            ->filter(static fn (string $permissionId): bool => $permissionId !== '')
            ->unique()
            ->values()
            ->all();

        if ($permissionIds === []) {
            return [];
        }

        if (! $this->tableExists('iam_menus') || ! $this->tableExists('iam_role_menus')) {
            return [];
        }

        try {
            $mappedMenus = IamRoleMenus::query()
                ->whereIn('id_iam_permissions', $permissionIds)
                ->with('menu')
                ->get()
                ->pluck('menu')
                ->filter()
                ->keyBy(fn (mixed $menu): string => (string) $menu->getKey());
        } catch (\Throwable) {
            return [];
        }

        if ($mappedMenus->isEmpty()) {
            return [];
        }

        $allMenus = $this->loadMenuAncestors($mappedMenus);

        if ($allMenus->isEmpty()) {
            return [];
        }

        return $this->buildMenuTree($allMenus);
    }

    /**
     * @param  Collection<string, mixed>  $menus
     * @return Collection<string, mixed>
     */
    private function loadMenuAncestors(Collection $menus): Collection
    {
        $allMenus = $menus;
        $pendingParentIds = $menus
            ->map(static fn (mixed $menu): ?int => $menu->parent)
            ->filter(static fn (?int $parentId): bool => $parentId !== null)
            ->unique()
            ->values();

        while ($pendingParentIds->isNotEmpty()) {
            $missingParentIds = $pendingParentIds
                ->reject(fn (int $parentId): bool => $allMenus->has((string) $parentId))
                ->values();

            if ($missingParentIds->isEmpty()) {
                break;
            }

            /** @var EloquentCollection<int, mixed> $parents */
            $parents = \App\Modules\IAM\Infrastructure\Eloquent\IamMenus::query()
                ->whereIn('id', $missingParentIds->all())
                ->get()
                ->keyBy(fn (mixed $menu): string => (string) $menu->getKey());

            if ($parents->isEmpty()) {
                break;
            }

            $allMenus = $allMenus->union($parents);
            $pendingParentIds = $parents
                ->map(static fn (mixed $menu): ?int => $menu->parent)
                ->filter(static fn (?int $parentId): bool => $parentId !== null)
                ->unique()
                ->values();
        }

        return $allMenus;
    }

    /**
     * @param  Collection<string, mixed>  $menus
     * @return array<int, array<string, mixed>>
     */
    private function buildMenuTree(Collection $menus): array
    {
        $menuRecords = $menus
            ->map(function (mixed $menu): array {
                return [
                    'id' => (int) $menu->getKey(),
                    'text' => (string) $menu->text,
                    'url_path' => $menu->url_path === null ? null : (int) $menu->url_path,
                    'parent' => $menu->parent === null ? null : (int) $menu->parent,
                    'order' => $menu->order === null ? null : (int) $menu->order,
                    'class' => $menu->class,
                    'icon' => $menu->icon,
                    'external_href' => $menu->external_href,
                    'portal_mode' => $menu->portal_mode,
                ];
            })
            ->sort(fn (array $left, array $right): int => $this->menuSortComparator($left, $right))
            ->values();

        $menuMap = [];
        $childrenByParent = [];

        foreach ($menuRecords as $record) {
            $menuMap[$record['id']] = $record;
            $childrenByParent[$record['parent'] ?? 0][] = $record['id'];
        }

        $rootIds = [];

        foreach (array_keys($menuMap) as $menuId) {
            $parentId = $menuMap[$menuId]['parent'];

            if ($parentId === null || ! array_key_exists($parentId, $menuMap)) {
                $rootIds[] = $menuId;
            }
        }

        usort($rootIds, fn (int $left, int $right): int => $this->menuSortComparator($menuMap[$left], $menuMap[$right]));

        return array_values(array_map(
            fn (int $menuId): array => $this->buildMenuNode($menuId, $menuMap, $childrenByParent),
            $rootIds
        ));
    }

    /**
     * @param  array<int, array<string, mixed>>  $menuMap
     * @param  array<int, array<int, int>>  $childrenByParent
     * @return array<string, mixed>
     */
    private function buildMenuNode(int $menuId, array $menuMap, array $childrenByParent): array
    {
        $node = $menuMap[$menuId];
        $childIds = $childrenByParent[$menuId] ?? [];

        usort($childIds, fn (int $left, int $right): int => $this->menuSortComparator($menuMap[$left], $menuMap[$right]));

        $node['children'] = array_values(array_map(
            fn (int $childId): array => $this->buildMenuNode($childId, $menuMap, $childrenByParent),
            $childIds
        ));

        return $node;
    }

    /**
     * @param  array<string, mixed>  $left
     * @param  array<string, mixed>  $right
     */
    private function menuSortComparator(array $left, array $right): int
    {
        $leftOrder = $left['order'] ?? PHP_INT_MAX;
        $rightOrder = $right['order'] ?? PHP_INT_MAX;

        if ($leftOrder !== $rightOrder) {
            return $leftOrder <=> $rightOrder;
        }

        return $left['id'] <=> $right['id'];
    }

    /**
     * @param  Collection<int, mixed>  $codes
     * @return array<int, string>
     */
    private function normalizePermissionCodes(Collection $codes): array
    {
        return $codes
            ->map(static fn (mixed $code): string => Str::lower(trim((string) $code)))
            ->filter(static fn (string $code): bool => $code !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function tableExists(string $table): bool
    {
        return $this->schemaLookup($table, null);
    }

    private function columnExists(string $table, string $column): bool
    {
        return $this->schemaLookup($table, $column);
    }

    private function schemaLookup(string $table, ?string $column): bool
    {
        static $schemaPresence = [];

        $key = $table.':'.($column ?? '*');

        if (array_key_exists($key, $schemaPresence)) {
            return $schemaPresence[$key];
        }

        try {
            $schema = app('db')->connection()->getSchemaBuilder();

            if ($column === null) {
                return $schemaPresence[$key] = $schema->hasTable($table);
            }

            return $schemaPresence[$key] = $schema->hasColumn($table, $column);
        } catch (QueryException) {
            return $schemaPresence[$key] = false;
        } catch (\Throwable) {
            return $schemaPresence[$key] = false;
        }
    }
}
