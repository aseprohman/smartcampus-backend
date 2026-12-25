<?php

namespace Tests\Modules\IAM\Feature;

use App\Core\Infrastructure\Eloquent\SystemFeature;
use App\Core\Infrastructure\Eloquent\SystemModule;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Support\Str;

final class RoutesIndexFilterTest extends IamFeatureTestCase
{
    public function test_index_routes_supports_filter_by_id_system_features(): void
    {
        $actor = $this->createUser([
            'username' => 'routes-index-filter-actor',
            'email' => 'routes-index-filter-actor@example.test',
        ]);

        $this->grantRoutePermission($actor, 'iam.routes.index', 'GET', 'api/iam/routes');

        $module = SystemModule::query()->firstOrCreate(
            ['module' => 'Testing'],
            [
                'namespace' => 'App\\Modules\\Testing',
                'description' => 'Testing',
                'is_system' => false,
                'is_active' => true,
            ]
        );

        $featureAlpha = SystemFeature::query()->firstOrCreate(
            [
                'id_system_modules' => $module->getKey(),
                'features_folder' => 'Testing.Alpha',
            ],
            [
                'namespace' => 'App\\Modules\\Testing\\Presentation\\Routes\\Alpha',
                'description' => [],
                'is_system' => false,
                'is_active' => true,
            ]
        );

        $featureBeta = SystemFeature::query()->firstOrCreate(
            [
                'id_system_modules' => $module->getKey(),
                'features_folder' => 'Testing.Beta',
            ],
            [
                'namespace' => 'App\\Modules\\Testing\\Presentation\\Routes\\Beta',
                'description' => [],
                'is_system' => false,
                'is_active' => true,
            ]
        );

        $routeAlpha = IamRoutes::query()->create([
            'method' => 'GET',
            'uri_pattern' => 'api/testing/routes-index-filter/'.Str::lower(Str::random(8)).'/alpha',
            'permission_code' => 'testing.routes.index.alpha',
            'id_system_features' => $featureAlpha->getKey(),
            'module' => 'testing',
            'route_name' => 'testing.routes.index.alpha',
            'is_protected' => true,
            'notes' => null,
        ]);

        $routeBeta = IamRoutes::query()->create([
            'method' => 'GET',
            'uri_pattern' => 'api/testing/routes-index-filter/'.Str::lower(Str::random(8)).'/beta',
            'permission_code' => 'testing.routes.index.beta',
            'id_system_features' => $featureBeta->getKey(),
            'module' => 'testing',
            'route_name' => 'testing.routes.index.beta',
            'is_protected' => true,
            'notes' => null,
        ]);

        $permissionAlpha = $this->createPermission([
            'code' => 'testing.routes.index.alpha',
            'name' => 'Testing Routes Index Alpha',
        ]);
        $permissionBeta = $this->createPermission([
            'code' => 'testing.routes.index.beta',
            'name' => 'Testing Routes Index Beta',
        ]);

        $this->attachPermissionToActor($actor, $permissionAlpha);
        $this->attachPermissionToActor($actor, $permissionBeta);

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/routes?id_system_features='.$featureAlpha->getKey())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', (int) $routeAlpha->id)
            ->assertJsonPath('data.0.label', $routeAlpha->permission_code)
            ->assertJsonMissing([
                'id' => (int) $routeBeta->id,
            ]);

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/routes?search_id_system_features='.$featureBeta->getKey())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', (int) $routeBeta->id)
            ->assertJsonPath('data.0.label', $routeBeta->permission_code)
            ->assertJsonMissing([
                'id' => (int) $routeAlpha->id,
            ]);
    }

    private function createPermission(array $attributes = []): IamPermissions
    {
        $permission = new IamPermissions;
        $permission->code = (string) ($attributes['code'] ?? 'iam.routes.index.'.Str::lower(Str::random(8)));
        $permission->name = (string) ($attributes['name'] ?? Str::headline(str_replace('.', ' ', $permission->code)));
        $permission->status = (string) ($attributes['status'] ?? 'active');
        $permission->is_system = (bool) ($attributes['is_system'] ?? false);
        $permission->is_assignable = (bool) ($attributes['is_assignable'] ?? true);
        $permission->metadata = $attributes['metadata'] ?? [];
        $permission->save();

        return $permission;
    }

    private function attachPermissionToActor(IamUsers $actor, IamPermissions $permission): void
    {
        $role = new IamRoles;
        $role->code = 'route-index-role-'.Str::lower(Str::random(8));
        $role->name = 'Route Index Role';
        $role->status = 'active';
        $role->is_system = false;
        $role->is_assignable = true;
        $role->save();

        $rolePermission = new IamRolePermissions;
        $rolePermission->role_id = (string) $role->id;
        $rolePermission->permission_id = (string) $permission->id;
        $rolePermission->save();

        $userRole = new IamUserRoles;
        $userRole->user_id = (string) $actor->id;
        $userRole->role_id = (string) $role->id;
        $userRole->save();
    }

    private function grantRoutePermission(IamUsers $actor, string $permissionCode, string $method, string $uriPattern): void
    {
        $permission = IamPermissions::query()->where('code', $permissionCode)->first() ?? $this->createPermission([
            'code' => $permissionCode,
            'name' => Str::headline(str_replace('.', ' ', $permissionCode)),
        ]);

        $route = IamRoutes::query()->updateOrCreate(
            [
                'method' => strtoupper($method),
                'uri_pattern' => $uriPattern,
            ],
            [
                'permission_code' => $permissionCode,
                'module' => explode('.', $permissionCode)[0] ?? 'iam',
                'route_name' => null,
                'is_protected' => true,
            ]
        );

        IamRoutesPermissions::query()->updateOrCreate(
            [
                'id_iam_routes' => $route->id,
            ],
            [
                'id_iam_permissions' => $permission->id,
            ]
        );

        $role = new IamRoles;
        $role->code = 'route-index-grant-'.Str::lower(Str::random(8));
        $role->name = 'Route Index Grant Role';
        $role->status = 'active';
        $role->is_system = false;
        $role->is_assignable = true;
        $role->save();

        $rolePermission = new IamRolePermissions;
        $rolePermission->role_id = (string) $role->id;
        $rolePermission->permission_id = (string) $permission->id;
        $rolePermission->save();

        $userRole = new IamUserRoles;
        $userRole->user_id = (string) $actor->id;
        $userRole->role_id = (string) $role->id;
        $userRole->save();
    }
}
