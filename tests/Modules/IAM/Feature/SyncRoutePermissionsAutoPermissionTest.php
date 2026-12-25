<?php

namespace Tests\Modules\IAM\Feature;

use App\Modules\IAM\Application\Actions\SyncRoutePermissionsAction;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;

final class SyncRoutePermissionsAutoPermissionTest extends IamFeatureTestCase
{
    public function test_sync_route_permissions_auto_creates_missing_permission_before_binding_route(): void
    {
        $permissionCode = 'iam.auto.generated.permission';
        $groupCode = 'iam.auto.generated';

        self::assertFalse(IamPermissions::query()->where('code', $groupCode)->exists());

        $summary = app(SyncRoutePermissionsAction::class)->execute([
            [
                'method' => 'GET',
                'uri_pattern' => 'api/iam/auto-generated/test',
                'permission_code' => $permissionCode,
            ],
        ], false);

        $permission = IamPermissions::query()->where('code', $groupCode)->first();

        self::assertInstanceOf(IamPermissions::class, $permission);
        self::assertSame('Iam Auto Generated', $permission->name);
        self::assertSame('iam', $permission->module);
        self::assertSame('auto-generated', $permission->category);
        self::assertSame('active', $permission->status);
        self::assertSame(['created_permission_codes' => [$permissionCode]], [
            'created_permission_codes' => $summary['created_permission_codes'] ?? [],
        ]);

        $routePermission = IamRoutesPermissions::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/iam/auto-generated/test')
            ->first();

        self::assertInstanceOf(IamRoutesPermissions::class, $routePermission);
        self::assertSame((int) $permission->getKey(), (int) $routePermission->id_iam_permissions);
        self::assertSame($permissionCode, $routePermission->permission?->code);
    }

    public function test_sync_route_permissions_keeps_public_route_but_removes_stale_permission_binding(): void
    {
        $permission = IamPermissions::query()->get()->first(static fn (IamPermissions $item): bool => (string) $item->code === 'iam.publicized.route');

        if (! $permission instanceof IamPermissions) {
            $permission = new IamPermissions();
            $permission->name = 'Iam Publicized Route';
            $permission->code = 'iam.publicized.route';
            $permission->module = 'iam';
            $permission->category = 'publicized';
            $permission->status = 'active';
            $permission->is_system = false;
            $permission->is_assignable = true;
            $permission->metadata = [];
            $permission->save();
        }

        $route = IamRoutes::query()->updateOrCreate(
            [
                'method' => 'GET',
                'uri_pattern' => 'api/iam/publicized-route',
            ],
            [
                'module' => 'iam',
                'route_name' => 'iam.publicized-route',
                'is_protected' => true,
                'permission_code' => 'iam.publicized.route',
            ]
        );

        IamRoutesPermissions::query()->updateOrCreate(
            ['id_iam_routes' => $route->getKey()],
            [
                'permission_code' => 'iam.publicized.route',
                'id_iam_permissions' => $permission->getKey(),
            ]
        );

        $summary = app(SyncRoutePermissionsAction::class)->execute([
            [
                'method' => 'GET',
                'uri_pattern' => 'api/iam/publicized-route',
                'route_name' => 'iam.publicized-route',
                'is_protected' => false,
            ],
        ], true);

        $route->refresh();

        self::assertFalse((bool) $route->is_protected);
        self::assertNull(IamRoutesPermissions::query()->where('id_iam_routes', $route->getKey())->first());
        self::assertSame(1, $summary['public_routes_count'] ?? 0);
        self::assertSame(1, $summary['route_permissions_deleted'] ?? 0);
    }
}
