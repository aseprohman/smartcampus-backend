<?php

namespace Tests\Modules\IAM\Feature\Middleware;

use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class PermissionDeniedSecurityEventTest extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['audit.defer_until_commit' => false]);
    }

    public function test_unconfigured_permission_route_creates_security_event_in_mongo(): void
    {
        $actor = $this->createUser([
            'username' => 'permission-denied',
            'email' => 'permission-denied@example.test',
        ]);

        $this->ensureRoutePermissionExists('iam.oauth_client.index', 'GET', 'api/iam/oauth-clients');

        $response = $this->actingAs($actor, 'api')->getJson('/api/iam/oauth-clients', [
            'X-Request-Id' => '91000000-0000-4000-8000-000000000001',
        ]);

        $response->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', ErrorCode::FORBIDDEN->value);

        $event = $this->latestMongoDocumentByKey('security_events', [
            'correlation_id' => '91000000-0000-4000-8000-000000000001',
        ]);

        self::assertNotNull($event);
        self::assertSame('permission', $event['event_type']);
        self::assertContains($event['action'], [
            'iam.permission.route_not_configured',
            'iam.permission.denied',
        ]);
        self::assertSame('blocked', $event['status']);
        self::assertSame('91000000-0000-4000-8000-000000000001', $event['correlation_id']);
        self::assertSame((string) $actor->id, data_get($event, 'actor.id'));
        self::assertSame('iam.oauth_client.index', data_get($event, 'metadata.permission_code'));
    }

    private function ensureRoutePermissionExists(string $permissionCode, string $method, string $uriPattern): void
    {
        $permission = IamPermissions::query()->where('code', $permissionCode)->first();

        if (! $permission instanceof IamPermissions) {
            $permission = new IamPermissions;
            $permission->code = $permissionCode;
            $permission->name = str($permissionCode)->replace('.', ' ')->headline()->toString();
            $permission->module = 'iam';
            $permission->category = 'management';
            $permission->status = 'active';
            $permission->is_system = false;
            $permission->is_assignable = true;
            $permission->save();
        }

        $patterns = array_values(array_unique(array_filter([
            trim($uriPattern),
            trim(rtrim($uriPattern, '/')),
            trim(rtrim($uriPattern, '/').'/'),
        ])));

        foreach ($patterns as $pattern) {
            $routePermission = IamRoutesPermissions::query()
                ->where('method', strtoupper($method))
                ->where('uri_pattern', $pattern)
                ->first() ?? new IamRoutesPermissions;

            $routePermission->method = strtoupper($method);
            $routePermission->uri_pattern = $pattern;
            $routePermission->id_iam_permissions = $permission->getKey();
            $routePermission->save();
        }

        app(IamCacheService::class)->invalidateRoutePermissions($permissionCode);
    }
}
