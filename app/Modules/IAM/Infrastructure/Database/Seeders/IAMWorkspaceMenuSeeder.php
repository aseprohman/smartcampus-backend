<?php

namespace App\Modules\IAM\Infrastructure\Database\Seeders;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspaceMenu;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspaceMenu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;

final class IAMWorkspaceMenuSeeder extends Seeder
{
    private const SEED_SOURCE = 'IAMWorkspaceMenuSeeder';

    /** @throws JsonException */
    public function run(): void
    {
        if (! $this->hasRequiredTables()) {
            return;
        }

        $roleCode = Str::lower(trim((string) config('iam.super_admin.role_code', 'super_admin')));
        $superAdmin = IamRoles::query()->active()->where('code', $roleCode)->first();
        if (! $superAdmin instanceof IamRoles) {
            throw new RuntimeException('Active super_admin role must exist before workspace menus are seeded.');
        }

        $anyChanged = false;
        foreach ($this->workspaceDefinitions() as $definition) {
            $changed = DB::transaction(function () use ($definition, $superAdmin): bool {
                $menuIds = [];
                $changed = false;
                $workspace = $this->upsertWorkspace($definition, $changed);
                $this->upsertMenuLevel(
                    workspace: $workspace,
                    items: $this->loadMenuCatalog($definition['code']),
                    parentId: null,
                    menuIds: $menuIds,
                    changed: $changed,
                );

                $changed = $this->retireRemovedSeedMenus($workspace, $menuIds) || $changed;
                $defaultMenuId = $this->resolveDefaultMenuId($workspace, $menuIds);
                $changed = $this->assignAllMenusToRole(
                    role: $superAdmin,
                    workspace: $workspace,
                    menuIds: $menuIds,
                    defaultMenuId: $defaultMenuId,
                    resetAssignments: $definition['code'] === 'student',
                ) || $changed;

                if ($definition['code'] === 'student') {
                    $studentRole = IamRoles::query()->active()->where('code', 'student')->first();
                    if ($studentRole instanceof IamRoles) {
                        $changed = $this->assignAllMenusToRole(
                            role: $studentRole,
                            workspace: $workspace,
                            menuIds: $menuIds,
                            defaultMenuId: $defaultMenuId,
                            resetAssignments: true,
                        ) || $changed;
                    }
                }

                if ($definition['code'] === 'operator') {
                    $academicAdmin = IamRoles::query()->active()->where('code', 'academic_admin')->first();
                    if ($academicAdmin instanceof IamRoles) {
                        $surveyMenuIds = $this->menuBranchIds($workspace, 'survey');
                        $surveyDefaultMenuId = IamWorkspaceMenu::query()
                            ->where('id_iam_workspaces', $workspace->id)
                            ->where('code', 'survey-dashboard')
                            ->value('id');
                        $changed = $this->assignAllMenusToRole(
                            role: $academicAdmin,
                            workspace: $workspace,
                            menuIds: $surveyMenuIds,
                            defaultMenuId: $surveyDefaultMenuId === null ? null : (int) $surveyDefaultMenuId,
                        ) || $changed;
                    }
                }

                if ($definition['code'] === 'lms') {
                    $lecturerRole = IamRoles::query()->active()->where('code', 'lecturer')->first();
                    if ($lecturerRole instanceof IamRoles) {
                        $changed = $this->assignAllMenusToRole(
                            role: $lecturerRole,
                            workspace: $workspace,
                            menuIds: $menuIds,
                            defaultMenuId: $defaultMenuId,
                        ) || $changed;
                    }
                }

                if ($definition['code'] === 'lecturer') {
                    $lecturerRole = IamRoles::query()->active()->where('code', 'lecturer')->first();
                    if ($lecturerRole instanceof IamRoles) {
                        $changed = $this->assignAllMenusToRole(
                            role: $lecturerRole,
                            workspace: $workspace,
                            menuIds: $menuIds,
                            defaultMenuId: $defaultMenuId,
                        ) || $changed;
                    }
                }

                if ($changed) {
                    IamWorkspace::query()->whereKey($workspace->id)->increment('menu_revision');
                }

                return $changed;
            });
            $anyChanged = $changed || $anyChanged;
            $this->command?->info(sprintf(
                'Workspace %s: static menus assigned to super_admin%s.',
                $definition['code'],
                $changed ? '' : ' (unchanged)',
            ));
        }

        if ($anyChanged && app()->bound(IamCacheService::class)) {
            app(IamCacheService::class)->invalidateMenus();
        }
    }

    /** @return array<int, array{code:string,name:string,description:string,sort_order:int}> */
    private function workspaceDefinitions(): array
    {
        return [
            ['code' => 'operator', 'name' => 'Operator', 'description' => 'Administrative and operational workspace.', 'sort_order' => 10],
            ['code' => 'lms', 'name' => 'LMS', 'description' => 'Learning management workspace.', 'sort_order' => 20],
            ['code' => 'pmb', 'name' => 'PMB', 'description' => 'Student admission workspace.', 'sort_order' => 30],
            ['code' => 'lecturer', 'name' => 'Lecturer', 'description' => 'Lecturer self-service workspace.', 'sort_order' => 40],
            ['code' => 'student', 'name' => 'Student', 'description' => 'Student self-service workspace.', 'sort_order' => 50],
            ['code' => 'digilib', 'name' => 'Digital Library', 'description' => 'Digital Library management and public services workspace.', 'sort_order' => 60],
        ];
    }

    /** @param array{code:string,name:string,description:string,sort_order:int} $definition */
    private function upsertWorkspace(array $definition, bool &$changed): IamWorkspace
    {
        $workspace = IamWorkspace::withTrashed()->firstOrNew(['code' => $definition['code']]);
        $workspace->fill([
            'name' => $definition['name'],
            'description' => $definition['description'],
            'sort_order' => $definition['sort_order'],
            'status' => 'active',
            'deleted_at' => null,
        ]);
        $changed = ! $workspace->exists || $workspace->isDirty() || $changed;
        $workspace->saveOrFail();

        return $workspace;
    }

    /**
     * @param  array<int, mixed>  $items
     * @param  array<int, int>  $menuIds
     */
    private function upsertMenuLevel(
        IamWorkspace $workspace,
        array $items,
        ?int $parentId,
        array &$menuIds,
        bool &$changed,
    ): void {
        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            $code = Str::lower(trim((string) ($item['id'] ?? '')));
            if ($label === '' || $code === '') {
                throw new RuntimeException('Every seeded workspace menu requires a non-empty id and label.');
            }

            $href = trim((string) ($item['href'] ?? ''));
            $children = is_array($item['children'] ?? null) ? array_values($item['children']) : [];
            $itemType = $href === ''
                ? 'group'
                : (Str::startsWith($href, ['http://', 'https://']) ? 'external_link' : 'internal_link');
            $declaredPermission = Str::lower(trim((string) ($item['permission'] ?? '')));
            $menu = IamWorkspaceMenu::withTrashed()->firstOrNew([
                'id_iam_workspaces' => $workspace->id,
                'code' => $code,
            ]);
            $existingMetadata = is_array($menu->metadata) ? $menu->metadata : [];
            $menu->fill([
                'parent_id' => $parentId,
                'label' => $label,
                'item_type' => $itemType,
                'route_path' => $itemType === 'internal_link' ? $href : null,
                'external_url' => $itemType === 'external_link' ? $href : null,
                'target' => $itemType === 'external_link' ? 'blank' : 'self',
                'icon' => $item['icon'] ?? null,
                'sort_order' => $index,
                'required_permission_id' => $this->permissionId($declaredPermission),
                'status' => 'active',
                'metadata' => [
                    ...$existingMetadata,
                    'seed_source' => self::SEED_SOURCE,
                    'declared_permission' => $declaredPermission !== '' ? $declaredPermission : null,
                ],
                'deleted_at' => null,
                'deleted_by' => null,
            ]);
            $changed = ! $menu->exists || $menu->isDirty() || $changed;
            $menu->saveOrFail();
            $menuIds[] = (int) $menu->id;

            $this->upsertMenuLevel($workspace, $children, (int) $menu->id, $menuIds, $changed);
        }
    }

    /** @param array<int, int> $retainedMenuIds */
    private function retireRemovedSeedMenus(IamWorkspace $workspace, array $retainedMenuIds): bool
    {
        $query = IamWorkspaceMenu::query()
            ->where('id_iam_workspaces', $workspace->id)
            ->where('metadata->seed_source', self::SEED_SOURCE);
        if ($retainedMenuIds !== []) {
            $query->whereNotIn('id', $retainedMenuIds);
        }
        $removedIds = $query->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        if ($removedIds === []) {
            return false;
        }

        IamRoleWorkspaceMenu::query()->whereIn('id_iam_workspace_menus', $removedIds)->delete();
        IamRoleWorkspace::query()->whereIn('default_menu_id', $removedIds)->update(['default_menu_id' => null]);
        IamWorkspaceMenu::query()->whereIn('id', $removedIds)->update([
            'deleted_at' => now(),
            'updated_at' => now(),
        ]);

        return true;
    }

    /**
     * @param  array<int, int>  $menuIds
     */
    private function assignAllMenusToRole(
        IamRoles $role,
        IamWorkspace $workspace,
        array $menuIds,
        ?int $defaultMenuId,
        bool $resetAssignments = false,
    ): bool {
        $changed = false;
        $roleWorkspace = IamRoleWorkspace::query()->firstOrNew([
            'id_iam_roles' => $role->id,
            'id_iam_workspaces' => $workspace->id,
        ]);
        $roleWorkspace->fill([
            'is_active' => true,
            'default_menu_id' => $defaultMenuId,
        ]);
        $changed = ! $roleWorkspace->exists || $roleWorkspace->isDirty();
        $roleWorkspace->saveOrFail();

        if ($resetAssignments) {
            $staleAssignments = IamRoleWorkspaceMenu::query()
                ->where('id_iam_roles', $role->id)
                ->where('id_iam_workspaces', $workspace->id);
            if ($menuIds !== []) {
                $staleAssignments->whereNotIn('id_iam_workspace_menus', $menuIds);
            }
            $changed = $staleAssignments->delete() > 0 || $changed;
        }

        $assignedIds = IamRoleWorkspaceMenu::query()
            ->where('id_iam_roles', $role->id)
            ->where('id_iam_workspaces', $workspace->id)
            ->whereIn('id_iam_workspace_menus', $menuIds)
            ->pluck('id_iam_workspace_menus')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        foreach (array_diff($menuIds, $assignedIds) as $menuId) {
            IamRoleWorkspaceMenu::query()->create([
                'id_iam_roles' => $role->id,
                'id_iam_workspaces' => $workspace->id,
                'id_iam_workspace_menus' => $menuId,
            ]);
            $changed = true;
        }

        return $changed;
    }

    /** @param array<int, int> $menuIds */
    private function resolveDefaultMenuId(IamWorkspace $workspace, array $menuIds): ?int
    {
        if ($menuIds === []) {
            return null;
        }

        $dashboardId = IamWorkspaceMenu::query()
            ->where('id_iam_workspaces', $workspace->id)
            ->whereIn('id', $menuIds)
            ->where('route_path', '/dashboard')
            ->value('id');
        if ($dashboardId !== null) {
            return (int) $dashboardId;
        }

        return IamWorkspaceMenu::query()
            ->where('id_iam_workspaces', $workspace->id)
            ->whereIn('id', $menuIds)
            ->where('item_type', 'internal_link')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->value('id');
    }

    /** @return array<int, int> */
    private function menuBranchIds(IamWorkspace $workspace, string $rootCode): array
    {
        $rootId = IamWorkspaceMenu::query()
            ->where('id_iam_workspaces', $workspace->id)
            ->where('code', $rootCode)
            ->value('id');
        if ($rootId === null) {
            return [];
        }

        return IamWorkspaceMenu::query()
            ->where('id_iam_workspaces', $workspace->id)
            ->where(fn ($query) => $query->whereKey($rootId)->orWhere('parent_id', $rootId))
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    private function permissionId(string $permissionCode): ?int
    {
        if ($permissionCode === '') {
            return null;
        }

        $permissionId = DB::table('iam_routes_permissions as route_permission')
            ->join('iam_routes as route', 'route.id', '=', 'route_permission.id_iam_routes')
            ->whereRaw('LOWER(route.permission_code) = ?', [$permissionCode])
            ->value('route_permission.id_iam_permissions');

        return $permissionId === null ? null : (int) $permissionId;
    }

    /** @return array<int, mixed> */
    private function loadMenuCatalog(string $workspaceCode): array
    {
        $path = __DIR__.'/Data/WorkspaceMenus/'.$workspaceCode.'.json';
        if (! is_readable($path)) {
            throw new RuntimeException('Workspace menu seed catalog is not readable: '.$workspaceCode);
        }

        $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($payload) || ! array_is_list($payload)) {
            throw new RuntimeException('Workspace menu seed catalog must contain a JSON array: '.$workspaceCode);
        }

        return $payload;
    }

    private function hasRequiredTables(): bool
    {
        foreach ([
            'iam_roles',
            'iam_routes',
            'iam_routes_permissions',
            'iam_workspaces',
            'iam_workspace_menus',
            'iam_role_workspaces',
            'iam_role_workspace_menus',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }
}
