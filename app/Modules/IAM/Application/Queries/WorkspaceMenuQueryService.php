<?php

namespace App\Modules\IAM\Application\Queries;

use App\Core\Application\Exceptions\ForbiddenException;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspaceMenu;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspaceMenu;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class WorkspaceMenuQueryService
{
    /**
     * @return array<string, mixed>
     */
    public function navigation(IamUsers $user, string $workspaceCode): array
    {
        $workspace = IamWorkspace::query()->active()->where('code', $workspaceCode)->firstOrFail();
        $roleIds = $user->roles()->active()->pluck('iam_roles.id')->map(fn (mixed $id): int => (int) $id)->all();
        $roleWorkspaces = IamRoleWorkspace::query()
            ->where('id_iam_workspaces', $workspace->id)
            ->whereIn('id_iam_roles', $roleIds)
            ->where('is_active', true)
            ->get();

        if ($roleWorkspaces->isEmpty()) {
            throw new ForbiddenException('Role user tidak memiliki akses ke workspace ini.');
        }

        $activeRoleIds = $roleWorkspaces->pluck('id_iam_roles')->map(fn (mixed $id): int => (int) $id)->sort()->values()->all();
        $roleSignature = sha1(implode(',', $activeRoleIds));
        $cacheKey = sprintf('iam:navigation:%s:%s:%s:%s', $user->uid, $workspace->code, $workspace->menu_revision, $roleSignature);

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($workspace, $roleWorkspaces, $activeRoleIds): array {
            $menuIds = IamRoleWorkspaceMenu::query()
                ->where('id_iam_workspaces', $workspace->id)
                ->whereIn('id_iam_roles', $activeRoleIds)
                ->pluck('id_iam_workspace_menus')
                ->unique()
                ->values();
            $menus = IamWorkspaceMenu::query()
                ->active()
                ->with('requiredPermission')
                ->where('id_iam_workspaces', $workspace->id)
                ->whereIn('id', $menuIds)
                ->get()
                ->keyBy(fn (IamWorkspaceMenu $menu): string => (string) $menu->id);
            $menus = $this->withAncestors($workspace, $menus, true);
            $defaultMenuId = $roleWorkspaces->pluck('default_menu_id')->filter()->first();
            $defaultMenu = $defaultMenuId === null ? null : $menus->get((string) $defaultMenuId);
            $tree = $this->tree($menus);
            $defaultHref = $defaultMenuId === null
                ? $this->firstHref($tree)
                : ($defaultMenu?->route_path ?? $defaultMenu?->external_url ?? $this->firstHref($tree));

            return [
                'workspace' => $this->workspacePayload($workspace),
                'revision' => (int) $workspace->menu_revision,
                'default_href' => $defaultHref,
                'menus' => $tree,
            ];
        });
    }

    /** @return array<int, array<string, mixed>> */
    public function workspaces(): array
    {
        return IamWorkspace::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (IamWorkspace $workspace): array => $this->workspacePayload($workspace))
            ->all();
    }

    /** @return array<string, mixed> */
    public function workspaceMenus(string $workspaceCode): array
    {
        $workspace = IamWorkspace::query()->where('code', $workspaceCode)->firstOrFail();
        $menus = IamWorkspaceMenu::query()
            ->with('requiredPermission')
            ->where('id_iam_workspaces', $workspace->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->keyBy(fn (IamWorkspaceMenu $menu): string => (string) $menu->id);

        return [
            'workspace' => $this->workspacePayload($workspace),
            'revision' => (int) $workspace->menu_revision,
            'menus' => $this->tree($menus, true),
        ];
    }

    /** @return array<string, mixed> */
    public function roleWorkspaceMenus(string $roleId, string $workspaceCode): array
    {
        $workspace = IamWorkspace::query()->where('code', $workspaceCode)->firstOrFail();
        $roleWorkspace = IamRoleWorkspace::query()
            ->where('id_iam_roles', $roleId)
            ->where('id_iam_workspaces', $workspace->id)
            ->first();
        $menuIds = IamRoleWorkspaceMenu::query()
            ->where('id_iam_roles', $roleId)
            ->where('id_iam_workspaces', $workspace->id)
            ->pluck('id_iam_workspace_menus')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        return [
            'workspace' => $this->workspacePayload($workspace),
            'role_id' => (int) $roleId,
            'is_active' => (bool) ($roleWorkspace?->is_active ?? false),
            'default_menu_id' => $roleWorkspace?->default_menu_id,
            'menu_ids' => $menuIds,
        ];
    }

    /**
     * @param  Collection<string, IamWorkspaceMenu>  $menus
     * @return Collection<string, IamWorkspaceMenu>
     */
    private function withAncestors(IamWorkspace $workspace, Collection $menus, bool $activeOnly): Collection
    {
        $all = $menus;
        $pending = $menus->pluck('parent_id')->filter()->unique()->values();

        while ($pending->isNotEmpty()) {
            $missing = $pending->reject(fn (mixed $id): bool => $all->has((string) $id))->values();
            if ($missing->isEmpty()) {
                break;
            }

            $query = IamWorkspaceMenu::query()
                ->with('requiredPermission')
                ->where('id_iam_workspaces', $workspace->id)
                ->whereIn('id', $missing);
            if ($activeOnly) {
                $query->active();
            }

            /** @var EloquentCollection<int, IamWorkspaceMenu> $parents */
            $parents = $query->get();
            if ($parents->isEmpty()) {
                break;
            }

            $keyedParents = $parents->keyBy(fn (IamWorkspaceMenu $menu): string => (string) $menu->id);
            $all = $all->union($keyedParents);
            $pending = $parents->pluck('parent_id')->filter()->unique()->values();
        }

        return $all;
    }

    /**
     * @param  Collection<string, IamWorkspaceMenu>  $menus
     * @return array<int, array<string, mixed>>
     */
    private function tree(Collection $menus, bool $management = false): array
    {
        $records = $menus->map(fn (IamWorkspaceMenu $menu): array => $this->menuPayload($menu, true));
        $byId = $records->keyBy(fn (array $menu): string => (string) $menu['database_id'])->all();
        $children = [];

        foreach ($byId as $menu) {
            $children[(string) ($menu['parent_id'] ?? 'root')][] = (string) $menu['database_id'];
        }

        $sortIds = function (array $ids) use ($byId): array {
            usort($ids, fn (string $left, string $right): int => [$byId[$left]['sort_order'], $byId[$left]['database_id']] <=> [$byId[$right]['sort_order'], $byId[$right]['database_id']]);

            return $ids;
        };
        $build = function (string $id) use (&$build, $byId, $children, $sortIds, $management): array {
            $node = $byId[$id];
            $node['children'] = array_map($build, $sortIds($children[$id] ?? []));
            if (! $management) {
                unset(
                    $node['database_id'],
                    $node['parent_id'],
                    $node['required_permission_id'],
                    $node['sort_order'],
                    $node['status'],
                    $node['route_path'],
                    $node['external_url'],
                    $node['metadata'],
                );
            }

            return $node;
        };
        $roots = array_keys($byId);
        $roots = array_values(array_filter($roots, fn (string $id): bool => $byId[$id]['parent_id'] === null || ! isset($byId[(string) $byId[$id]['parent_id']])));

        return array_map($build, $sortIds($roots));
    }

    /** @return array<string, mixed> */
    private function workspacePayload(IamWorkspace $workspace): array
    {
        return [
            'id' => (int) $workspace->id,
            'code' => (string) $workspace->code,
            'name' => (string) $workspace->name,
            'description' => $workspace->description,
            'base_path' => $workspace->base_path,
            'icon' => $workspace->icon,
            'sort_order' => (int) $workspace->sort_order,
            'status' => (string) $workspace->status,
            'menu_revision' => (int) $workspace->menu_revision,
        ];
    }

    /** @return array<string, mixed> */
    private function menuPayload(IamWorkspaceMenu $menu, bool $management): array
    {
        $permissionCodes = $menu->requiredPermission?->routeCodes() ?? [];
        $declaredPermission = Str::lower(trim((string) data_get($menu->metadata, 'declared_permission', '')));
        $payload = [
            'id' => (string) $menu->code,
            'database_id' => (int) $menu->id,
            'parent_id' => $menu->parent_id === null ? null : (int) $menu->parent_id,
            'label' => (string) $menu->label,
            'type' => (string) $menu->item_type,
            'href' => $menu->item_type === 'internal_link' ? $menu->route_path : $menu->external_url,
            'target' => (string) $menu->target,
            'icon' => $menu->icon,
            'permission' => $declaredPermission !== '' ? $declaredPermission : ($permissionCodes[0] ?? null),
            'required_permission_id' => $menu->required_permission_id,
            'sort_order' => (int) $menu->sort_order,
            'status' => (string) $menu->status,
        ];

        if (! $management) {
            unset($payload['database_id'], $payload['parent_id'], $payload['required_permission_id'], $payload['sort_order'], $payload['status']);
        } else {
            $payload['route_path'] = $menu->route_path;
            $payload['external_url'] = $menu->external_url;
            $payload['metadata'] = $menu->metadata ?? [];
        }

        return $payload;
    }

    /** @param array<int, array<string, mixed>> $menus */
    private function firstHref(array $menus): ?string
    {
        foreach ($menus as $menu) {
            if (is_string($menu['href'] ?? null) && $menu['href'] !== '') {
                return $menu['href'];
            }
            $childHref = $this->firstHref($menu['children'] ?? []);
            if ($childHref !== null) {
                return $childHref;
            }
        }

        return null;
    }
}
