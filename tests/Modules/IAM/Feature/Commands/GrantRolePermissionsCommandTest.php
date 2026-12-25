<?php

namespace Tests\Modules\IAM\Feature\Commands;

use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class GrantRolePermissionsCommandTest extends IamFeatureTestCase
{
    public function test_command_grants_permissions_to_role_by_module_and_last_segment_route_names(): void
    {
        $role = IamRoles::query()->create([
            'code' => 'master_operator_test',
            'name' => 'Master Operator Test',
            'status' => 'active',
            'is_system' => false,
            'is_assignable' => true,
            'metadata' => [],
        ]);

        foreach ([
            'master.m_negara.show',
            'master.m_provinsi.show',
            'master.m_negara.store',
            'master.m_provinsi.destroy',
        ] as $permissionCode) {
            $this->createPermissionGroup($permissionCode);
        }

        [$expectedGrantedCount, $expectedRolePermissionCount] = $this->expectedGrantCounts('master', ['show', 'store', 'destroy']);

        $this->artisan('iam:role:grant-permissions', [
            'id_role' => (string) $role->getKey(),
            'module' => 'master',
            'route_names' => ['show', 'store', 'destroy'],
        ])
            ->expectsOutputToContain('Grant permission ke role berhasil diproses.')
            ->expectsOutputToContain(sprintf('role_id: %s', (string) $role->getKey()))
            ->expectsOutputToContain(sprintf('granted_count: %d', $expectedGrantedCount))
            ->assertSuccessful();

        self::assertSame($expectedRolePermissionCount, IamRolePermissions::query()
            ->where('id_iam_roles', $role->getKey())
            ->count());
    }

    public function test_command_reports_missing_permissions_after_route_scan_but_still_grants_found_ones(): void
    {
        $role = IamRoles::query()->create([
            'code' => 'master_operator_missing_perm_test',
            'name' => 'Master Operator Missing Permission Test',
            'status' => 'active',
            'is_system' => false,
            'is_assignable' => true,
            'metadata' => [],
        ]);

        $this->createPermissionGroup('master.m_negara.show', ['name' => 'Master Negara Show']);

        [$expectedGrantedCount, $expectedRolePermissionCount, $expectedMissingCount] = $this->expectedGrantCounts('master', ['show', 'destroy']);

        $this->artisan('iam:role:grant-permissions', [
            'id_role' => (string) $role->getKey(),
            'module' => 'master',
            'route_names' => ['show', 'destroy'],
        ])
            ->expectsOutputToContain('Grant permission ke role berhasil diproses.')
            ->expectsOutputToContain(sprintf('granted_count: %d', $expectedGrantedCount))
            ->expectsOutputToContain(sprintf('missing_count: %d', $expectedMissingCount))
            ->assertSuccessful();

        if ($expectedMissingCount > 0) {
            $this->assertCommandWouldReportMissingPermissions('master', ['show', 'destroy']);
        }

        self::assertSame($expectedRolePermissionCount, IamRolePermissions::query()
            ->where('id_iam_roles', $role->getKey())
            ->count());
    }

    public function test_command_supports_all_route_name_parameter_for_one_module(): void
    {
        $role = IamRoles::query()->create([
            'code' => 'master_operator_all_test',
            'name' => 'Master Operator All Test',
            'status' => 'active',
            'is_system' => false,
            'is_assignable' => true,
            'metadata' => [],
        ]);

        foreach ([
            'master.m_negara.index',
            'master.m_negara.show',
            'master.m_negara.store',
            'master.m_negara.bulk',
            'master.m_negara.update',
            'master.m_negara.destroy',
            'master.m_provinsi.index',
            'master.m_provinsi.show',
        ] as $permissionCode) {
            $this->createPermissionGroup($permissionCode);
        }

        [$expectedGrantedCount, $expectedRolePermissionCount, $expectedMissingCount] = $this->expectedGrantCounts('master', ['all']);

        $this->artisan('iam:role:grant-permissions', [
            'id_role' => (string) $role->getKey(),
            'module' => 'master',
            'route_names' => ['all'],
        ])
            ->expectsOutputToContain('Grant permission ke role berhasil diproses.')
            ->expectsOutputToContain(sprintf('granted_count: %d', $expectedGrantedCount))
            ->expectsOutputToContain(sprintf('missing_count: %d', $expectedMissingCount))
            ->assertSuccessful();

        if ($expectedMissingCount > 0) {
            $this->assertCommandWouldReportMissingPermissions('master', ['all']);
        }

        self::assertSame($expectedRolePermissionCount, IamRolePermissions::query()
            ->where('id_iam_roles', $role->getKey())
            ->count());
    }

    private function createPermissionGroup(string $code, array $overrides = []): IamPermissions
    {
        $permission = IamPermissions::query()->where('code', $code)->first();

        if (! $permission instanceof IamPermissions) {
            $permission = new IamPermissions;
            $permission->code = $code;
            $permission->name = $overrides['name'] ?? Str::headline(str_replace('.', ' ', $code));
            $permission->module = $overrides['module'] ?? (explode('.', $code)[0] ?? 'iam');
            $permission->category = $overrides['category'] ?? (explode('.', $code)[1] ?? 'management');
            $permission->status = $overrides['status'] ?? 'active';
            $permission->is_system = $overrides['is_system'] ?? false;
            $permission->is_assignable = $overrides['is_assignable'] ?? true;
            $permission->metadata = $overrides['metadata'] ?? [];
            $permission->save();
        }

        IamRoutesPermissions::query()->updateOrCreate(
            [
                'method' => 'TEST',
                'uri_pattern' => '__tests__/permissions/'.str_replace('.', '/', $code),
            ],
            [
                'id_iam_permissions' => $permission->getKey(),
            ]
        );

        return $permission;
    }

    /**
     * @param  array<int, string>  $routeNames
     * @return array{0: int, 1: int, 2: int}
     */
    private function expectedGrantCounts(string $module, array $routeNames): array
    {
        $matchedCodes = $this->matchedPermissionCodes($module, $routeNames);
        $matchedPermissionIds = IamPermissions::query()
            ->whereIn('code', $matchedCodes)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
        $routePermissions = IamRoutesPermissions::query()
            ->whereIn('id_iam_permissions', $matchedPermissionIds)
            ->with('permission')
            ->get();
        $resolvedCodes = $routePermissions->pluck('permission.code')
            ->map(static fn (mixed $code): string => trim((string) $code))
            ->filter(static fn (string $code): bool => $code !== '')
            ->unique()
            ->values();
        $activeGroupIds = IamPermissions::query()
            ->active()
            ->whereIn('id', $routePermissions->pluck('id_iam_permissions')->unique()->values()->all())
            ->pluck('id')
            ->map(static fn (mixed $id): string => trim((string) $id))
            ->filter(static fn (string $id): bool => $id !== '')
            ->values();
        $grantedCodes = $routePermissions
            ->whereIn('id_iam_permissions', $activeGroupIds->all())
            ->pluck('permission.code')
            ->map(static fn (mixed $code): string => trim((string) $code))
            ->filter(static fn (string $code): bool => $code !== '')
            ->unique()
            ->values();

        return [
            $grantedCodes->count(),
            $activeGroupIds->unique()->count(),
            count(array_diff($matchedCodes, $resolvedCodes->all())),
        ];
    }

    /**
     * @param  array<int, string>  $routeNames
     * @return array<int, string>
     */
    private function matchedPermissionCodes(string $module, array $routeNames): array
    {
        $publicRoutes = array_values((array) config('iam.public_route_names', []));
        $matchAllActions = in_array('all', $routeNames, true);
        $matchedCodes = collect();

        foreach (RouteFacade::getRoutes() as $route) {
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

            $permissionCode = strtolower(trim(substr($permissionMiddleware, strlen('permission:'))));
            $segments = array_values(array_filter(explode('.', $permissionCode), static fn (string $segment): bool => $segment !== ''));

            if (count($segments) < 2 || $segments[0] !== $module) {
                continue;
            }

            $action = $segments[count($segments) - 1];
            if (! $matchAllActions && ! in_array($action, $routeNames, true)) {
                continue;
            }

            $matchedCodes->push($permissionCode);
        }

        return $matchedCodes->unique()->values()->all();
    }

    /**
     * @param  array<int, string>  $routeNames
     */
    private function assertCommandWouldReportMissingPermissions(string $module, array $routeNames): void
    {
        $matchedCodes = collect($this->matchedPermissionCodes($module, $routeNames));
        $matchedPermissionIds = IamPermissions::query()
            ->whereIn('code', $matchedCodes->all())
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
        $existingCodes = IamRoutesPermissions::query()
            ->whereIn('id_iam_permissions', $matchedPermissionIds)
            ->with('permission')
            ->get()
            ->pluck('permission.code')
            ->map(static fn (mixed $code): string => trim((string) $code))
            ->filter(static fn (string $code): bool => $code !== '');
        $missingCodes = $matchedCodes->diff($existingCodes)->values();

        self::assertNotEmpty($missingCodes);
    }
}
