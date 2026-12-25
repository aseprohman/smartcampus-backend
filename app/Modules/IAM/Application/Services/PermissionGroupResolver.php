<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use RuntimeException;

final class PermissionGroupResolver
{
    private static array $columnPresence = [];

    /**
     * @param array<int, string> $permissionIds
     * @return array{group_ids: array<int, string>, route_permissions: Collection<int, RoutePermission>, permissions: Collection<int, Permission>}
     */
    public function resolvePermissionIds(array $permissionIds): array
    {
        $permissionIds = array_values(array_unique(array_filter(array_map(
            static fn (mixed $value): string => trim((string) $value),
            $permissionIds
        ), static fn (string $value): bool => $value !== '')));

        $permissions = IamPermissions::query()
            ->whereIn('id', $permissionIds)
            ->get()
            ->keyBy(fn (IamPermissions $permission): string => (string) $permission->getKey());

        if ($permissions->count() !== count($permissionIds)) {
            throw new RuntimeException('One or more permissions do not exist.');
        }

        $groupIds = [];

        foreach ($permissionIds as $permissionId) {
            /** @var Permission $permission */
            $permission = $permissions->get($permissionId);
            $group = $this->canonicalGroupForPermission($permission);
            $groupIds[] = (string) $group->getKey();
        }

        $groupIds = array_values(array_unique($groupIds));
        $groupPermissions = IamPermissions::query()
            ->whereIn('id', $groupIds)
            ->get()
            ->keyBy(fn (IamPermissions $permission): string => (string) $permission->getKey());

        $routePermissions = IamRoutesPermissions::query()
            ->with('route')
            ->whereIn('id_iam_permissions', $groupIds)
            ->get()
            ->sortBy(fn (IamRoutesPermissions $routePermission): string => strtoupper((string) $routePermission->method).'|'.trim((string) $routePermission->uri_pattern))
            ->values();

        return [
            'group_ids' => $groupIds,
            'route_permissions' => $routePermissions,
            'permissions' => $groupPermissions,
        ];
    }

    public function canonicalGroupForPermission(IamPermissions $permission): IamPermissions
    {
        if ($permission->routePermissions()->exists()) {
            return $permission;
        }

        $group = IamPermissions::query()
            ->with('routePermissions')
            ->get()
            ->first(function (IamPermissions $candidate) use ($permission): bool {
                return (string) $candidate->module === (string) $permission->module
                    && (string) $candidate->category === (string) $permission->category
                    && $candidate->routePermissions()->exists();
            });

        return $group instanceof IamPermissions ? $group : $permission;
    }

    public function resolveOrCreateGroupForCapability(string $permissionCode, ?string $groupId = null, ?string $groupCode = null): IamPermissions
    {
        $groupCode = trim(strtolower($groupCode ?? ''));
        $module = $this->moduleFromGroupCode($groupCode !== '' ? $groupCode : $permissionCode);
        $category = $this->categoryFromGroupCode($groupCode !== '' ? $groupCode : $permissionCode);

        if ($groupId !== null && trim($groupId) !== '') {
            $group = IamPermissions::query()->find($groupId);
            if ($group instanceof IamPermissions) {
                return $group;
            }
        }

        if ($groupCode === '') {
            $groupCode = $this->groupCodeFromPermissionCode($permissionCode);
        }

        $group = IamPermissions::query()
            ->get()
            ->first(static fn (IamPermissions $permission): bool => (string) $permission->module === $module && (string) $permission->category === $category);

        if ($group instanceof IamPermissions) {
            return $group;
        }

        $group = new IamPermissions();
        $group->name = Str::headline(str_replace('.', ' ', $groupCode));
        if ($this->tableColumnExists('iam_permissions', 'description')) {
            $group->description = sprintf('Permission group for [%s.%s].', $module, $category);
        }
        $group->module = $module;
        $group->category = $category;
        $group->status = 'active';
        if ($this->tableColumnExists('iam_permissions', 'is_system')) {
            $group->is_system = false;
        }
        if ($this->tableColumnExists('iam_permissions', 'is_assignable')) {
            $group->is_assignable = true;
        }
        $group->metadata = [
            'kind' => 'group',
            'created_via' => 'iam_permission_group_resolver',
        ];
        $group->save();

        return $group->refresh();
    }

    public function groupCodeFromPermissionCode(string $permissionCode): string
    {
        $segments = array_values(array_filter(explode('.', Str::lower(trim($permissionCode))), static fn (string $segment): bool => $segment !== ''));

        if (count($segments) <= 1) {
            return Str::lower(trim($permissionCode));
        }

        array_pop($segments);

        return implode('.', $segments);
    }

    public function moduleFromGroupCode(string $groupCode): string
    {
        $segments = explode('.', Str::lower(trim($groupCode)));

        return $segments[0] ?? 'iam';
    }

    public function categoryFromGroupCode(string $groupCode): string
    {
        $segments = array_values(array_filter(explode('.', Str::lower(trim($groupCode))), static fn (string $segment): bool => $segment !== ''));

        if (count($segments) <= 1) {
            return 'general';
        }

        return implode('-', array_slice($segments, 1));
    }

    private function tableColumnExists(string $table, string $column): bool
    {
        $key = $table.':'.$column;

        if (array_key_exists($key, self::$columnPresence)) {
            return self::$columnPresence[$key];
        }

        try {
            return self::$columnPresence[$key] = app('db')->connection()->getSchemaBuilder()->hasColumn($table, $column);
        } catch (\Throwable) {
            return self::$columnPresence[$key] = false;
        }
    }
}
