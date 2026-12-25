<?php

namespace App\Modules\IAM\Application\Commands;

use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleWorkspaceMenu;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspace;
use App\Modules\IAM\Infrastructure\Eloquent\IamWorkspaceMenu;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;

final class ImportWorkspaceMenusCommand extends Command
{
    protected $signature = 'iam:workspace-menus:import
        {workspace : Workspace code}
        {source : Absolute JSON file path inside the application container}
        {--role=super_admin : Comma-separated role codes that receive every imported menu}
        {--role-id= : Comma-separated role IDs that receive every imported menu}
        {--resynchronize : Remove stale workspace menus, assignments, and related role permissions}';

    protected $description = 'Import a workspace menu JSON tree and bootstrap role-menu assignments.';

    /** @throws JsonException */
    public function handle(IamCacheService $cache, IamAuditLoggerService $audit): int
    {
        $workspaceCode = Str::lower(trim((string) $this->argument('workspace')));
        $source = trim((string) $this->argument('source'));
        if (! is_file($source) || ! is_readable($source)) {
            $this->error('Source JSON file is not readable.');

            return self::FAILURE;
        }

        $payload = json_decode((string) file_get_contents($source), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($payload) || ! array_is_list($payload)) {
            $this->error('Source JSON root must be an array.');

            return self::FAILURE;
        }

        $workspace = IamWorkspace::query()->where('code', $workspaceCode)->first();
        if (! $workspace instanceof IamWorkspace) {
            $this->error('Workspace not found: '.$workspaceCode);

            return self::FAILURE;
        }

        $roleOption = (string) $this->option('role');
        if (trim((string) $this->option('role-id')) !== '' && ! $this->input->hasParameterOption('--role')) {
            $roleOption = '';
        }
        $roleCodes = collect(explode(',', $roleOption))
            ->map(fn (string $code): string => Str::lower(trim($code)))
            ->filter()
            ->unique()
            ->values();
        $roleIds = collect(explode(',', (string) $this->option('role-id')))
            ->map(fn (string $id): string => trim($id))
            ->filter()
            ->each(function (string $id): void {
                if (! ctype_digit($id) || (int) $id < 1) {
                    throw new RuntimeException('Bootstrap role IDs must be positive integers.');
                }
            })
            ->map(fn (string $id): int => (int) $id)
            ->unique()
            ->values();
        $roleIdsByCode = IamRoles::query()->active()->whereIn('code', $roleCodes)->pluck('id')->map(fn (mixed $id): int => (int) $id);
        if ($roleCodes->isNotEmpty() && $roleIdsByCode->count() !== $roleCodes->count()) {
            throw new RuntimeException('One or more bootstrap role codes do not exist or are inactive.');
        }
        $activeRoleIds = IamRoles::query()->active()->whereIn('id', $roleIds)->pluck('id')->map(fn (mixed $id): int => (int) $id);
        if ($roleIds->isNotEmpty() && $activeRoleIds->count() !== $roleIds->count()) {
            throw new RuntimeException('One or more bootstrap role IDs do not exist or are inactive.');
        }
        $explicitRoleIds = $roleIdsByCode->merge($activeRoleIds)->unique()->values()->all();
        $resynchronize = (bool) $this->option('resynchronize');

        $permissionCodes = $this->collectPermissionCodes($payload);
        $permissionIdsByCode = $this->permissionIdsByCode($permissionCodes);
        $missingPermissionCodes = array_values(array_diff($permissionCodes, array_keys($permissionIdsByCode)));
        if ($missingPermissionCodes !== []) {
            throw new RuntimeException(
                'Unknown IAM route permission(s): '.implode(', ', $missingPermissionCodes).'. Run iam:permissions:sync first.'
            );
        }

        $stats = DB::transaction(function () use ($workspace, $payload, $explicitRoleIds, $permissionIdsByCode, $resynchronize): array {
            $stats = [
                'menus' => 0,
                'assignments' => 0,
                'permissions' => 0,
                'removed_menus' => 0,
                'removed_assignments' => 0,
                'removed_permissions' => 0,
            ];
            $previousMenus = IamWorkspaceMenu::query()
                ->where('id_iam_workspaces', $workspace->id)
                ->get(['id', 'code', 'required_permission_id']);
            $permissionIds = array_values(array_unique(array_values($permissionIdsByCode)));
            foreach ($explicitRoleIds as $roleId) {
                foreach ($permissionIds as $permissionId) {
                    $stats['permissions'] += DB::table('iam_role_permissions')->insertOrIgnore([
                        'id_iam_roles' => $roleId,
                        'id_iam_permissions' => $permissionId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
            $this->importLevel($workspace, $payload, null, $explicitRoleIds, $stats);
            if ($resynchronize) {
                $this->removeStaleState(
                    $workspace,
                    $previousMenus->all(),
                    $this->collectMenuCodes($payload),
                    $permissionIds,
                    $explicitRoleIds,
                    $stats,
                );
            }
            IamWorkspace::query()->whereKey($workspace->id)->increment('menu_revision');

            return $stats;
        });

        $cache->invalidateMenus();
        foreach ($explicitRoleIds as $roleId) {
            $cache->invalidateRolePermissions((string) $roleId);
        }
        $audit->recordMutation(
            action: 'iam.workspace_menus.imported',
            entity: $workspace,
            before: null,
            after: ['workspace' => $workspaceCode, 'stats' => $stats],
            context: ['entity_type' => 'iam_workspace'],
            metadata: [
                'bootstrap_role_codes' => $roleCodes->all(),
                'bootstrap_role_ids' => $roleIds->all(),
            ],
            summary: 'IAM workspace menus imported',
        );
        $this->info(sprintf(
            'Imported %d menus, ensured %d role assignments, added %d role permissions, removed %d stale menus, %d assignments, and %d role permissions for workspace %s.',
            $stats['menus'],
            $stats['assignments'],
            $stats['permissions'],
            $stats['removed_menus'],
            $stats['removed_assignments'],
            $stats['removed_permissions'],
            $workspaceCode
        ));

        return self::SUCCESS;
    }

    /**
     * @param  array<int, mixed>  $items
     * @param  array<int, int>  $explicitRoleIds
     * @param  array{menus:int, assignments:int, permissions:int, removed_menus:int, removed_assignments:int, removed_permissions:int}  $stats
     */
    private function importLevel(IamWorkspace $workspace, array $items, ?int $parentId, array $explicitRoleIds, array &$stats): void
    {
        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? $item['text'] ?? ''));
            if ($label === '') {
                continue;
            }

            $code = Str::lower(trim((string) ($item['id'] ?? $item['code'] ?? Str::slug($label))));
            $href = trim((string) ($item['href'] ?? $item['path'] ?? ''));
            $children = is_array($item['children'] ?? null) ? array_values($item['children']) : [];
            $itemType = $children !== [] && $href === ''
                ? 'group'
                : (Str::startsWith($href, ['http://', 'https://']) ? 'external_link' : 'internal_link');
            $permissionId = $this->permissionId((string) ($item['permission'] ?? ''));
            $menu = IamWorkspaceMenu::withTrashed()->firstOrNew([
                'id_iam_workspaces' => $workspace->id,
                'code' => $code,
            ]);
            $menu->parent_id = $parentId;
            $menu->label = $label;
            $menu->item_type = $itemType;
            $menu->route_path = $itemType === 'internal_link' ? ($href !== '' ? $href : null) : null;
            $menu->external_url = $itemType === 'external_link' ? $href : null;
            $menu->target = $itemType === 'external_link' ? 'blank' : 'self';
            $menu->icon = $item['icon'] ?? null;
            $menu->sort_order = $index;
            $menu->required_permission_id = $permissionId;
            $menu->status = 'active';
            $menu->deleted_at = null;
            if ($itemType === 'internal_link' && $menu->route_path === null) {
                $menu->item_type = 'group';
            }
            $menu->saveOrFail();
            $stats['menus']++;

            $roleIds = $explicitRoleIds;
            if ($permissionId !== null) {
                $permissionRoleIds = DB::table('iam_role_permissions')
                    ->where('id_iam_permissions', $permissionId)
                    ->pluck('id_iam_roles')
                    ->map(fn (mixed $id): int => (int) $id)
                    ->all();
                $roleIds = array_values(array_unique([...$roleIds, ...$permissionRoleIds]));
            }
            foreach ($roleIds as $roleId) {
                IamRoleWorkspace::query()->updateOrCreate(
                    ['id_iam_roles' => $roleId, 'id_iam_workspaces' => $workspace->id],
                    ['is_active' => true]
                );
                IamRoleWorkspaceMenu::query()->firstOrCreate([
                    'id_iam_roles' => $roleId,
                    'id_iam_workspaces' => $workspace->id,
                    'id_iam_workspace_menus' => $menu->id,
                ]);
                $stats['assignments']++;
            }

            if ($children !== []) {
                $this->importLevel($workspace, $children, (int) $menu->id, $explicitRoleIds, $stats);
            }
        }
    }

    private function permissionId(string $permissionCode): ?int
    {
        $permissionCode = Str::lower(trim($permissionCode));
        if ($permissionCode === '') {
            return null;
        }

        $permissionId = DB::table('iam_routes_permissions as route_permission')
            ->join('iam_routes as route', 'route.id', '=', 'route_permission.id_iam_routes')
            ->whereRaw('LOWER(route.permission_code) = ?', [$permissionCode])
            ->value('route_permission.id_iam_permissions');

        return $permissionId === null ? null : (int) $permissionId;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, string>
     */
    private function collectPermissionCodes(array $items): array
    {
        $codes = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $declared = array_merge(
                [(string) ($item['permission'] ?? '')],
                is_array($item['permissions'] ?? null) ? $item['permissions'] : []
            );
            foreach ($declared as $code) {
                $normalized = Str::lower(trim((string) $code));
                if ($normalized !== '') {
                    $codes[$normalized] = $normalized;
                }
            }

            if (is_array($item['children'] ?? null)) {
                foreach ($this->collectPermissionCodes(array_values($item['children'])) as $code) {
                    $codes[$code] = $code;
                }
            }
        }

        ksort($codes);

        return array_values($codes);
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, string>
     */
    private function collectMenuCodes(array $items): array
    {
        $codes = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? $item['text'] ?? ''));
            if ($label === '') {
                continue;
            }
            $code = Str::lower(trim((string) ($item['id'] ?? $item['code'] ?? Str::slug($label))));
            if ($code !== '') {
                $codes[$code] = $code;
            }
            if (is_array($item['children'] ?? null)) {
                foreach ($this->collectMenuCodes(array_values($item['children'])) as $childCode) {
                    $codes[$childCode] = $childCode;
                }
            }
        }

        return array_values($codes);
    }

    /**
     * @param  array<int, IamWorkspaceMenu>  $previousMenus
     * @param  array<int, string>  $currentMenuCodes
     * @param  array<int, int>  $currentPermissionIds
     * @param  array<int, int>  $explicitRoleIds
     * @param  array{menus:int, assignments:int, permissions:int, removed_menus:int, removed_assignments:int, removed_permissions:int}  $stats
     */
    private function removeStaleState(
        IamWorkspace $workspace,
        array $previousMenus,
        array $currentMenuCodes,
        array $currentPermissionIds,
        array $explicitRoleIds,
        array &$stats,
    ): void {
        $currentCodeLookup = array_fill_keys($currentMenuCodes, true);
        $staleMenus = collect($previousMenus)->filter(
            static fn (IamWorkspaceMenu $menu): bool => ! isset($currentCodeLookup[Str::lower((string) $menu->code)])
        );
        $staleMenuIds = $staleMenus->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        $previousPermissionIds = collect($previousMenus)
            ->pluck('required_permission_id')
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->unique();

        if ($staleMenuIds !== []) {
            $stats['removed_assignments'] += IamRoleWorkspaceMenu::query()
                ->where('id_iam_workspaces', $workspace->id)
                ->whereIn('id_iam_workspace_menus', $staleMenuIds)
                ->delete();
            $stats['removed_menus'] += IamWorkspaceMenu::query()
                ->where('id_iam_workspaces', $workspace->id)
                ->whereIn('id', $staleMenuIds)
                ->delete();
        }

        $stalePermissionIds = $previousPermissionIds->diff($currentPermissionIds)->values()->all();
        foreach ($explicitRoleIds as $roleId) {
            foreach ($stalePermissionIds as $permissionId) {
                $stillRequired = IamRoleWorkspaceMenu::query()
                    ->join('iam_workspace_menus as menu', 'menu.id', '=', 'iam_role_workspace_menus.id_iam_workspace_menus')
                    ->where('iam_role_workspace_menus.id_iam_roles', $roleId)
                    ->where('menu.required_permission_id', $permissionId)
                    ->whereNull('menu.deleted_at')
                    ->exists();
                if (! $stillRequired) {
                    $stats['removed_permissions'] += DB::table('iam_role_permissions')
                        ->where('id_iam_roles', $roleId)
                        ->where('id_iam_permissions', $permissionId)
                        ->delete();
                }
            }
        }
    }

    /**
     * @param  array<int, string>  $permissionCodes
     * @return array<string, int>
     */
    private function permissionIdsByCode(array $permissionCodes): array
    {
        if ($permissionCodes === []) {
            return [];
        }

        return DB::table('iam_routes_permissions as route_permission')
            ->join('iam_routes as route', 'route.id', '=', 'route_permission.id_iam_routes')
            ->whereIn(DB::raw('LOWER(route.permission_code)'), $permissionCodes)
            ->get(['route.permission_code', 'route_permission.id_iam_permissions'])
            ->mapWithKeys(static fn (object $row): array => [
                Str::lower(trim((string) $row->permission_code)) => (int) $row->id_iam_permissions,
            ])
            ->all();
    }
}
