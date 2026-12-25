<?php

namespace Tests\Modules\IAM\Feature;

use App\Modules\IAM\Application\Actions\SyncRoutePermissionsAction;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class RoutePermissionCacheTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cache.default', 'array');
        Cache::store('array')->flush();
    }

    public function test_route_catalog_cache_uses_single_global_key(): void
    {
        $cache = app(IamCacheService::class);
        $key = $cache->routeCatalogCacheKey();

        self::assertSame('iam:routes:catalog', $key);
    }

    public function test_route_permission_sync_invalidates_global_route_catalog(): void
    {
        $permission = $this->createPermission('iam.route.cache.sync');
        $cache = app(IamCacheService::class);
        Cache::put($cache->routeCatalogCacheKey(), [
            'GET:api/iam/oauth-clients' => [
                'method' => 'GET',
                'uri_pattern' => 'api/iam/oauth-clients',
                'permission_code' => 'iam.oauth_client.index',
                'permission_id' => '1',
            ],
        ], 300);

        app(SyncRoutePermissionsAction::class)->execute([
            [
                'method' => 'GET',
                'uri_pattern' => 'api/iam/oauth-clients',
                'permission_id' => (string) $permission->id,
                'permission_code' => $permission->code,
            ],
        ], true);

        self::assertFalse(Cache::has($cache->routeCatalogCacheKey()));
    }

    public function test_permission_denied_remains_denied_after_route_permission_lookup_is_cached(): void
    {
        $actor = $this->createUser([
            'username' => 'route-cache-denied',
            'email' => 'route-cache-denied@example.test',
        ]);
        $permission = $this->createPermission('iam.oauth_client.index');

        $routePermission = IamRoutesPermissions::query()
            ->where('method', 'GET')
            ->where('uri_pattern', 'api/iam/oauth-clients')
            ->first() ?? new IamRoutesPermissions;
        $routePermission->method = 'GET';
        $routePermission->uri_pattern = 'api/iam/oauth-clients';
        $routePermission->id_iam_permissions = $permission->id;
        $routePermission->save();

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/oauth-clients')
            ->assertForbidden();

        $this->actingAs($actor, 'api')
            ->getJson('/api/iam/oauth-clients')
            ->assertForbidden();
    }

    private function createPermission(string $code): IamPermissions
    {
        $permission = IamPermissions::query()->where('code', $code)->first();

        if ($permission instanceof IamPermissions) {
            return $permission;
        }

        $permission = new IamPermissions;
        $permission->code = $code;
        $permission->name = Str::headline(str_replace('.', ' ', $code));
        $permission->module = explode('.', $code)[0] ?? 'iam';
        $permission->category = explode('.', $code)[1] ?? 'management';
        $permission->status = 'active';
        $permission->is_system = false;
        $permission->is_assignable = true;
        $permission->save();

        $routePermission = new IamRoutesPermissions;
        $routePermission->method = 'TEST';
        $routePermission->uri_pattern = '__tests__/permissions/'.str_replace('.', '/', $code);
        $routePermission->id_iam_permissions = $permission->getKey();
        $routePermission->permission_code = $code;
        $routePermission->save();

        return $permission;
    }
}
