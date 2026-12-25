<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspaceMenu;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspaceMenu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class WorkspaceMenuMutationService
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $audit,
        private IamCacheService $cache,
    ) {}

    public function createWorkspace(array $data, ?string $actorId): IamWorkspace
    {
        $workspace = $this->transactions->run(function () use ($data, $actorId): IamWorkspace {
            $workspace = new IamWorkspace;
            $workspace->fill($this->workspaceAttributes($data));
            $workspace->created_by = $actorId;
            $workspace->updated_by = $actorId;
            $workspace->saveOrFail();

            return $workspace->refresh();
        });
        $this->audit->recordMutation('iam.workspace.created', $workspace, null, $workspace->toArray(), ['actor_id' => $actorId]);

        return $workspace;
    }

    public function updateWorkspace(IamWorkspace $workspace, array $data, ?string $actorId): IamWorkspace
    {
        $before = $workspace->toArray();
        $workspace = $this->transactions->run(function () use ($workspace, $data, $actorId): IamWorkspace {
            $workspace->fill($this->workspaceAttributes($data));
            $workspace->updated_by = $actorId;
            $workspace->menu_revision = DB::raw('menu_revision + 1');
            $workspace->saveOrFail();

            return $workspace->refresh();
        });
        $this->cache->invalidateMenus();
        $this->audit->recordMutation('iam.workspace.updated', $workspace, $before, $workspace->toArray(), ['actor_id' => $actorId]);

        return $workspace;
    }

    public function createMenu(IamWorkspace $workspace, array $data, ?string $actorId): IamWorkspaceMenu
    {
        $menu = $this->transactions->run(function () use ($workspace, $data, $actorId): IamWorkspaceMenu {
            $menu = new IamWorkspaceMenu;
            $menu->id_iam_workspaces = $workspace->id;
            $menu->fill($this->menuAttributes($workspace, $data));
            $menu->created_by = $actorId;
            $menu->updated_by = $actorId;
            $menu->saveOrFail();
            $this->assertValidTree($workspace);
            $this->bumpRevision($workspace);

            return $menu->refresh()->load('requiredPermission');
        });
        $this->cache->invalidateMenus();
        $this->audit->recordMutation('iam.workspace_menu.created', $menu, null, $menu->toArray(), ['actor_id' => $actorId]);

        return $menu;
    }

    public function updateMenu(IamWorkspace $workspace, IamWorkspaceMenu $menu, array $data, ?string $actorId): IamWorkspaceMenu
    {
        $this->assertMenuWorkspace($workspace, $menu);
        $before = $menu->toArray();
        $menu = $this->transactions->run(function () use ($workspace, $menu, $data, $actorId): IamWorkspaceMenu {
            $menu->fill($this->menuAttributes($workspace, $data));
            $menu->updated_by = $actorId;
            $menu->saveOrFail();
            $this->assertValidTree($workspace);
            $this->bumpRevision($workspace);

            return $menu->refresh()->load('requiredPermission');
        });
        $this->cache->invalidateMenus();
        $this->audit->recordMutation('iam.workspace_menu.updated', $menu, $before, $menu->toArray(), ['actor_id' => $actorId]);

        return $menu;
    }

    public function deleteMenu(IamWorkspace $workspace, IamWorkspaceMenu $menu, ?string $actorId): void
    {
        $this->assertMenuWorkspace($workspace, $menu);
        $before = $menu->toArray();
        $this->transactions->run(function () use ($workspace, $menu, $actorId): void {
            $ids = $this->subtreeIds($workspace, $menu->id);
            IamRoleWorkspaceMenu::query()->whereIn('id_iam_workspace_menus', $ids)->delete();
            IamRoleWorkspace::query()->whereIn('default_menu_id', $ids)->update(['default_menu_id' => null]);
            IamWorkspaceMenu::query()->whereIn('id', $ids)->update([
                'deleted_by' => $actorId,
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);
            $this->bumpRevision($workspace);
        });
        $this->cache->invalidateMenus();
        $this->audit->recordMutation('iam.workspace_menu.deleted', $menu, $before, null, ['actor_id' => $actorId]);
    }

    public function reorderMenus(IamWorkspace $workspace, array $items, ?string $actorId): void
    {
        $before = IamWorkspaceMenu::query()->where('id_iam_workspaces', $workspace->id)->get(['id', 'parent_id', 'sort_order'])->toArray();
        $this->transactions->run(function () use ($workspace, $items, $actorId): void {
            foreach ($items as $item) {
                $menu = IamWorkspaceMenu::query()
                    ->where('id_iam_workspaces', $workspace->id)
                    ->findOrFail($item['id']);
                $menu->parent_id = $item['parent_id'] ?? null;
                $menu->sort_order = $item['sort_order'];
                $menu->updated_by = $actorId;
                $menu->saveOrFail();
            }
            $this->assertValidTree($workspace);
            $this->bumpRevision($workspace);
        });
        $this->cache->invalidateMenus();
        $after = IamWorkspaceMenu::query()->where('id_iam_workspaces', $workspace->id)->get(['id', 'parent_id', 'sort_order'])->toArray();
        $this->audit->recordMutation('iam.workspace_menu.reordered', $workspace, ['menus' => $before], ['menus' => $after], ['actor_id' => $actorId]);
    }

    public function replaceRoleMenus(IamRoles $role, IamWorkspace $workspace, array $data, ?string $actorId): IamRoleWorkspace
    {
        $menuIds = collect($data['menu_ids'] ?? [])->map(fn (mixed $id): int => (int) $id)->unique()->values();
        $menus = IamWorkspaceMenu::query()->where('id_iam_workspaces', $workspace->id)->whereIn('id', $menuIds)->get();
        if ($menus->count() !== $menuIds->count()) {
            throw ValidationException::withMessages(['menu_ids' => 'Satu atau lebih menu bukan milik workspace yang dipilih.']);
        }

        $rolePermissionIds = $role->permissions()->pluck('iam_permissions.id');
        $missingPermissionMenus = $menus->filter(fn (IamWorkspaceMenu $menu): bool => $menu->required_permission_id !== null && ! $rolePermissionIds->contains($menu->required_permission_id));
        if ($missingPermissionMenus->isNotEmpty()) {
            throw ValidationException::withMessages([
                'menu_ids' => 'Role belum memiliki permission untuk menu: '.$missingPermissionMenus->pluck('label')->implode(', '),
            ]);
        }

        $before = IamRoleWorkspaceMenu::query()
            ->where('id_iam_roles', $role->id)
            ->where('id_iam_workspaces', $workspace->id)
            ->pluck('id_iam_workspace_menus')
            ->all();
        $roleWorkspace = $this->transactions->run(function () use ($role, $workspace, $data, $menuIds, $actorId): IamRoleWorkspace {
            $roleWorkspace = IamRoleWorkspace::query()->firstOrNew([
                'id_iam_roles' => $role->id,
                'id_iam_workspaces' => $workspace->id,
            ]);
            if (! $roleWorkspace->exists) {
                $roleWorkspace->created_by = $actorId;
            }
            $roleWorkspace->is_active = (bool) ($data['is_active'] ?? true);
            $roleWorkspace->default_menu_id = $data['default_menu_id'] ?? null;
            $roleWorkspace->updated_by = $actorId;
            $roleWorkspace->saveOrFail();

            IamRoleWorkspaceMenu::query()
                ->where('id_iam_roles', $role->id)
                ->where('id_iam_workspaces', $workspace->id)
                ->delete();
            foreach ($menuIds as $menuId) {
                IamRoleWorkspaceMenu::query()->create([
                    'id_iam_roles' => $role->id,
                    'id_iam_workspaces' => $workspace->id,
                    'id_iam_workspace_menus' => $menuId,
                    'created_by' => $actorId,
                ]);
            }
            $this->bumpRevision($workspace);

            return $roleWorkspace->refresh();
        });
        $this->cache->invalidateUsersByRole((string) $role->id);
        $this->audit->recordMutation(
            'iam.role_workspace_menus.replaced',
            $roleWorkspace,
            ['menu_ids' => $before],
            ['menu_ids' => $menuIds->all()],
            ['actor_id' => $actorId, 'entity_type' => 'iam_role_workspace']
        );

        return $roleWorkspace;
    }

    /** @return array<string, mixed> */
    private function workspaceAttributes(array $data): array
    {
        return array_filter([
            'code' => isset($data['code']) ? Str::lower(trim((string) $data['code'])) : null,
            'name' => $data['name'] ?? null,
            'description' => $data['description'] ?? null,
            'base_path' => $data['base_path'] ?? null,
            'icon' => $data['icon'] ?? null,
            'sort_order' => $data['sort_order'] ?? null,
            'status' => $data['status'] ?? null,
        ], fn (mixed $value): bool => $value !== null);
    }

    /** @return array<string, mixed> */
    private function menuAttributes(IamWorkspace $workspace, array $data): array
    {
        $parentId = $data['parent_id'] ?? null;
        if ($parentId !== null && ! IamWorkspaceMenu::query()->where('id_iam_workspaces', $workspace->id)->whereKey($parentId)->exists()) {
            throw ValidationException::withMessages(['parent_id' => 'Parent menu bukan milik workspace yang dipilih.']);
        }

        return array_filter([
            'parent_id' => array_key_exists('parent_id', $data) ? $parentId : null,
            'code' => isset($data['code']) ? Str::lower(trim((string) $data['code'])) : null,
            'label' => $data['label'] ?? null,
            'item_type' => $data['item_type'] ?? null,
            'route_path' => array_key_exists('route_path', $data) ? $data['route_path'] : null,
            'external_url' => array_key_exists('external_url', $data) ? $data['external_url'] : null,
            'target' => $data['target'] ?? null,
            'icon' => array_key_exists('icon', $data) ? $data['icon'] : null,
            'sort_order' => $data['sort_order'] ?? null,
            'required_permission_id' => array_key_exists('required_permission_id', $data) ? $data['required_permission_id'] : null,
            'status' => $data['status'] ?? null,
            'metadata' => array_key_exists('metadata', $data) ? $data['metadata'] : null,
        ], fn (mixed $value, string $key): bool => $value !== null || in_array($key, ['parent_id', 'route_path', 'external_url', 'icon', 'required_permission_id', 'metadata'], true), ARRAY_FILTER_USE_BOTH);
    }

    private function assertValidTree(IamWorkspace $workspace): void
    {
        $parents = IamWorkspaceMenu::query()->where('id_iam_workspaces', $workspace->id)->pluck('parent_id', 'id')->all();
        foreach (array_keys($parents) as $id) {
            $seen = [];
            $current = $id;
            while (($parents[$current] ?? null) !== null) {
                if (isset($seen[$current])) {
                    throw ValidationException::withMessages(['parent_id' => 'Struktur menu mengandung siklus.']);
                }
                $seen[$current] = true;
                $current = $parents[$current];
            }
        }
    }

    /** @return array<int, int> */
    private function subtreeIds(IamWorkspace $workspace, int $rootId): array
    {
        $ids = [$rootId];
        for ($offset = 0; $offset < count($ids); $offset++) {
            foreach (IamWorkspaceMenu::query()->where('id_iam_workspaces', $workspace->id)->where('parent_id', $ids[$offset])->pluck('id') as $childId) {
                $ids[] = (int) $childId;
            }
        }

        return array_values(array_unique($ids));
    }

    private function bumpRevision(IamWorkspace $workspace): void
    {
        IamWorkspace::query()->whereKey($workspace->id)->increment('menu_revision');
    }

    private function assertMenuWorkspace(IamWorkspace $workspace, IamWorkspaceMenu $menu): void
    {
        if ((int) $menu->id_iam_workspaces !== (int) $workspace->id) {
            throw ValidationException::withMessages(['menu' => 'Menu bukan milik workspace yang dipilih.']);
        }
    }
}
