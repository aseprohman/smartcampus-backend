<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspaceMenu;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspaceMenu;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class AccessManagementQueryService
{
    /** @return array<string, mixed> */
    public function summary(): array
    {
        $permissionCount = IamPermissions::query()->active()->count();
        $mappedPermissionCount = IamPermissions::query()->active()->whereHas('routePermissions')->count();

        return [
            'users' => [
                'total' => IamUsers::query()->count(),
                'active' => IamUsers::query()->active()->count(),
                'locked' => IamUsers::query()->whereNotNull('locked_at')->count(),
            ],
            'roles' => [
                'total' => IamRoles::query()->count(),
                'active' => IamRoles::query()->active()->count(),
                'system' => IamRoles::query()->system()->count(),
            ],
            'permissions' => [
                'total' => $permissionCount,
                'generated' => IamPermissions::query()->active()->where('is_generated', true)->count(),
                'without_routes' => max($permissionCount - $mappedPermissionCount, 0),
            ],
            'workspaces' => [
                'active' => IamWorkspace::query()->active()->count(),
                'menus' => IamWorkspaceMenu::query()->active()->count(),
            ],
            'consistency' => [
                'role_menu_permission_mismatches' => DB::table('iam_role_workspace_menus as assignment')
                    ->join('iam_workspace_menus as menu', 'menu.id', '=', 'assignment.id_iam_workspace_menus')
                    ->leftJoin('iam_role_permissions as role_permission', function ($join): void {
                        $join->on('role_permission.id_iam_roles', '=', 'assignment.id_iam_roles')
                            ->on('role_permission.id_iam_permissions', '=', 'menu.required_permission_id');
                    })
                    ->whereNull('menu.deleted_at')
                    ->whereNotNull('menu.required_permission_id')
                    ->whereNull('role_permission.id')
                    ->count(),
            ],
        ];
    }

    /** @return array<string, mixed>|null */
    public function user(string|int $userId): ?array
    {
        $user = IamUsers::query()->with([
            'profile',
            'mapping',
            'roles.permissions.routePermissions.route',
            'roles.permissions.systemModule',
            'roles.permissions.systemFeature',
            'directPermissions.routePermissions.route',
            'directPermissions.systemModule',
            'directPermissions.systemFeature',
            'accessScopes.accessScopeType',
        ])->find($userId);
        if (! $user instanceof IamUsers) {
            return null;
        }

        $permissions = [];
        foreach ($user->roles as $role) {
            foreach ($role->permissions as $permission) {
                $id = (int) $permission->id;
                $permissions[$id] ??= ['permission' => $permission, 'roles' => [], 'direct_effect' => null];
                $permissions[$id]['roles'][(int) $role->id] = $this->roleSummary($role);
            }
        }
        foreach ($user->directPermissions as $permission) {
            $id = (int) $permission->id;
            $permissions[$id] ??= ['permission' => $permission, 'roles' => [], 'direct_effect' => null];
            $permissions[$id]['direct_effect'] = (bool) ($permission->pivot?->is_allowed ?? false) ? 'allow' : 'deny';
        }

        $effectivePermissions = collect($permissions)->map(function (array $entry): array {
            $directEffect = $entry['direct_effect'];
            $allowed = $directEffect === 'deny' ? false : ($directEffect === 'allow' || $entry['roles'] !== []);

            return [
                ...$this->permissionSummary($entry['permission']),
                'allowed' => $allowed,
                'sources' => [
                    'roles' => array_values($entry['roles']),
                    'direct_effect' => $directEffect,
                ],
            ];
        })->sortBy(fn (array $permission): string => implode('|', [
            $permission['module'] ?? '',
            $permission['feature'] ?? '',
            $permission['name'] ?? '',
        ]))->values()->all();

        $roleIds = $user->roles->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        $roleWorkspaces = $roleIds === []
            ? collect()
            : IamRoleWorkspace::query()->with(['workspace', 'defaultMenu'])
                ->whereIn('id_iam_roles', $roleIds)->where('is_active', true)->get();
        $menuAssignments = $roleIds === []
            ? collect()
            : IamRoleWorkspaceMenu::query()->with(['workspace', 'menu'])
                ->whereIn('id_iam_roles', $roleIds)->get();
        $deniedPermissionIds = collect($effectivePermissions)
            ->where('allowed', false)->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        $visibleDeniedMenus = $deniedPermissionIds === [] ? collect() : $menuAssignments
            ->filter(fn (IamRoleWorkspaceMenu $assignment): bool => in_array(
                (int) ($assignment->menu?->required_permission_id ?? 0),
                $deniedPermissionIds,
                true,
            ));

        return [
            'user' => [
                'id' => (int) $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'name' => $user->profile?->full_name,
                'status' => $user->status,
                'user_type' => $user->user_type,
                'is_system' => (bool) $user->is_system,
                'is_assignable' => (bool) $user->is_assignable,
                'must_change_password' => (bool) $user->must_change_password,
                'email_verified_at' => $user->email_verified_at?->toISOString(),
                'last_login_at' => $user->last_login_at?->toISOString(),
                'locked_at' => $user->locked_at?->toISOString(),
                'mapping' => $user->mapping === null ? null : [
                    'id_mahasiswa' => $user->mapping->id_mahasiswa,
                    'id_dosen_staff' => $user->mapping->id_dosen_staff,
                    'id_pmb_calon' => $user->mapping->id_pmb_calon,
                ],
            ],
            'roles' => $user->roles->map(fn (IamRoles $role): array => $this->roleSummary($role))->values()->all(),
            'direct_permissions' => $user->directPermissions->map(fn (IamPermissions $permission): array => [
                ...$this->permissionSummary($permission),
                'effect' => (bool) ($permission->pivot?->is_allowed ?? false) ? 'allow' : 'deny',
            ])->values()->all(),
            'effective_permissions' => $effectivePermissions,
            'access_scopes' => $user->accessScopes->map(fn ($scope): array => [
                'id' => (int) $scope->id,
                'type_id' => (int) $scope->id_iam_access_scope_types,
                'type_code' => $scope->accessScopeType?->code,
                'type_name' => $scope->accessScopeType?->name,
                'value' => $scope->scope_value,
                'expires_at' => $this->dateTime($scope->expires_at),
            ])->values()->all(),
            'workspaces' => $roleWorkspaces->groupBy('id_iam_workspaces')->map(function (Collection $items) use ($menuAssignments): array {
                $first = $items->first();
                $workspaceId = (int) $first->id_iam_workspaces;
                $workspaceMenus = $menuAssignments->where('id_iam_workspaces', $workspaceId);

                return [
                    'id' => $workspaceId,
                    'code' => $first->workspace?->code,
                    'name' => $first->workspace?->name,
                    'default_href' => $first->defaultMenu?->route_path,
                    'role_ids' => $items->pluck('id_iam_roles')->map(fn (mixed $id): int => (int) $id)->unique()->values()->all(),
                    'menu_count' => $workspaceMenus->pluck('id_iam_workspace_menus')->unique()->count(),
                ];
            })->values()->all(),
            'consistency_issues' => $visibleDeniedMenus->map(fn (IamRoleWorkspaceMenu $assignment): array => [
                'code' => 'VISIBLE_MENU_DIRECTLY_DENIED',
                'workspace' => $assignment->workspace?->code,
                'menu_id' => $assignment->menu?->code,
                'menu_label' => $assignment->menu?->label,
                'permission_id' => $assignment->menu?->required_permission_id,
            ])->unique(fn (array $issue): string => ($issue['workspace'] ?? '').'|'.($issue['menu_id'] ?? ''))->values()->all(),
        ];
    }

    /** @return array<string, mixed>|null */
    public function role(string|int $roleId): ?array
    {
        $role = IamRoles::query()->with([
            'permissions.routePermissions.route',
            'permissions.systemModule',
            'permissions.systemFeature',
            'roleAccessScopeRules.accessScopeType',
        ])->withCount('users')->find($roleId);
        if (! $role instanceof IamRoles) {
            return null;
        }

        $workspaces = IamRoleWorkspace::query()->with(['workspace', 'defaultMenu'])
            ->where('id_iam_roles', $role->id)->get();
        $assignments = IamRoleWorkspaceMenu::query()->with(['workspace', 'menu.requiredPermission'])
            ->where('id_iam_roles', $role->id)->get();
        $permissionIds = $role->permissions->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        $mismatches = $assignments->filter(fn (IamRoleWorkspaceMenu $assignment): bool => $assignment->menu?->required_permission_id !== null
            && ! in_array((int) $assignment->menu->required_permission_id, $permissionIds, true)
        );

        return [
            'role' => [
                ...$this->roleSummary($role),
                'description' => $role->description,
                'users_count' => (int) $role->users_count,
            ],
            'permissions' => $role->permissions->map(fn (IamPermissions $permission): array => $this->permissionSummary($permission))
                ->sortBy(fn (array $permission): string => implode('|', [$permission['module'] ?? '', $permission['feature'] ?? '', $permission['name'] ?? '']))
                ->values()->all(),
            'workspaces' => $workspaces->map(function (IamRoleWorkspace $roleWorkspace) use ($assignments): array {
                $menus = $assignments->where('id_iam_workspaces', $roleWorkspace->id_iam_workspaces);

                return [
                    'id' => (int) $roleWorkspace->id_iam_workspaces,
                    'code' => $roleWorkspace->workspace?->code,
                    'name' => $roleWorkspace->workspace?->name,
                    'is_active' => (bool) $roleWorkspace->is_active,
                    'default_menu_id' => $roleWorkspace->default_menu_id,
                    'default_href' => $roleWorkspace->defaultMenu?->route_path,
                    'menu_count' => $menus->count(),
                    'menus' => $menus->map(fn (IamRoleWorkspaceMenu $assignment): array => [
                        'id' => (int) $assignment->id_iam_workspace_menus,
                        'code' => $assignment->menu?->code,
                        'label' => $assignment->menu?->label,
                        'required_permission_id' => $assignment->menu?->required_permission_id,
                    ])->values()->all(),
                ];
            })->values()->all(),
            'access_scope_rules' => $role->roleAccessScopeRules->map(fn ($rule): array => [
                'id' => (int) $rule->id,
                'type_id' => (int) $rule->id_iam_access_scope_types,
                'type_code' => $rule->accessScopeType?->code,
                'type_name' => $rule->accessScopeType?->name,
            ])->values()->all(),
            'consistency_issues' => $mismatches->map(fn (IamRoleWorkspaceMenu $assignment): array => [
                'code' => 'MENU_PERMISSION_MISSING',
                'workspace' => $assignment->workspace?->code,
                'menu_id' => $assignment->menu?->code,
                'menu_label' => $assignment->menu?->label,
                'permission_id' => $assignment->menu?->required_permission_id,
            ])->values()->all(),
        ];
    }

    /** @return array<string, mixed>|null */
    public function permission(string|int $permissionId): ?array
    {
        $permission = IamPermissions::query()->with([
            'systemModule',
            'systemFeature',
            'routePermissions.route',
            'roles',
            'users',
        ])->find($permissionId);
        if (! $permission instanceof IamPermissions) {
            return null;
        }
        $menus = IamWorkspaceMenu::query()->with('workspace')
            ->where('required_permission_id', $permission->id)->get();

        return [
            'permission' => $this->permissionSummary($permission),
            'routes' => $permission->routePermissions->map(fn ($mapping): array => [
                'id' => (int) $mapping->id,
                'code' => $mapping->route?->permissionCode(),
                'method' => $mapping->route?->method,
                'uri_pattern' => $mapping->route?->uri_pattern,
                'route_name' => $mapping->route?->route_name,
                'module' => $mapping->route?->module,
            ])->values()->all(),
            'roles' => $permission->roles->map(fn (IamRoles $role): array => $this->roleSummary($role))->values()->all(),
            'users' => $permission->users->map(fn (IamUsers $user): array => [
                'id' => (int) $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'status' => $user->status,
                'effect' => (bool) ($user->pivot?->is_allowed ?? false) ? 'allow' : 'deny',
            ])->values()->all(),
            'workspace_menus' => $menus->map(fn (IamWorkspaceMenu $menu): array => [
                'id' => (int) $menu->id,
                'code' => $menu->code,
                'label' => $menu->label,
                'workspace' => $menu->workspace?->code,
                'status' => $menu->status,
            ])->values()->all(),
            'usage_counts' => [
                'routes' => $permission->routePermissions->count(),
                'roles' => $permission->roles->count(),
                'users' => $permission->users->count(),
                'workspace_menus' => $menus->count(),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function roleSummary(IamRoles $role): array
    {
        return [
            'id' => (int) $role->id,
            'code' => $role->code,
            'name' => $role->name,
            'status' => $role->status,
            'is_system' => (bool) $role->is_system,
            'is_assignable' => (bool) $role->is_assignable,
        ];
    }

    /** @return array<string, mixed> */
    private function permissionSummary(IamPermissions $permission): array
    {
        return [
            'id' => (int) $permission->id,
            'name' => $permission->name,
            'description' => $permission->description,
            'module' => $permission->module,
            'feature' => $permission->category,
            'category' => $permission->category,
            'status' => $permission->status,
            'is_system' => (bool) $permission->is_system,
            'is_assignable' => (bool) $permission->is_assignable,
            'is_generated' => (bool) $permission->is_generated,
            'route_codes' => $permission->routeCodes(),
        ];
    }

    private function dateTime(mixed $value): ?string
    {
        if (is_object($value) && method_exists($value, 'toISOString')) {
            return $value->toISOString();
        }

        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
