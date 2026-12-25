<?php

namespace Tests\Feature\System;

use App\Modules\IAM\Infrastructure\Database\Seeders\IAMRoutePermissionSeeder;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Tests\TestCase;

final class WorkflowRouteContractTest extends TestCase
{
    #[DataProvider('routeProvider')]
    public function test_workflow_routes_require_authentication_and_permission(string $name, string $uri, string $permission): void
    {
        $route = Route::getRoutes()->getByName($name);
        self::assertNotNull($route);
        self::assertSame($uri, $route->uri());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:'.$permission, $route->gatherMiddleware());
    }

    /** @return array<string, array{string,string,string}> */
    public static function routeProvider(): array
    {
        return [
            'templates' => ['system.workflows.templates.index', 'api/system/workflows/templates', 'system.workflows.templates.view'],
            'save graph' => ['system.workflows.versions.graph.update', 'api/system/workflows/versions/{versionId}/graph', 'system.workflows.templates.update'],
            'publish' => ['system.workflows.versions.publish', 'api/system/workflows/versions/{versionId}/publish', 'system.workflows.templates.publish'],
            'retire version' => ['system.workflows.versions.retire', 'api/system/workflows/versions/{versionId}/retire', 'system.workflows.templates.publish'],
            'resolver preview' => ['system.workflows.actor-resolvers.preview', 'api/system/workflows/actor-resolvers/{resolverId}/preview', 'system.workflows.resolvers.manage'],
            'resolver retire' => ['system.workflows.actor-resolvers.retire', 'api/system/workflows/actor-resolvers/{resolverId}/retire', 'system.workflows.resolvers.manage'],
            'instances' => ['system.workflows.instances.index', 'api/system/workflows/instances', 'system.workflows.instances.view'],
            'inbox' => ['system.workflows.inbox', 'api/system/workflows/inbox', 'system.workflows.inbox.view'],
            'decision' => ['system.workflows.assignments.decision', 'api/system/workflows/assignments/{assignmentId}/decision', 'system.workflows.inbox.decide'],
        ];
    }

    public function test_every_workflow_route_has_an_exact_seeded_route_permission_binding(): void
    {
        $catalog = (new ReflectionClass(IAMRoutePermissionSeeder::class))
            ->getConstant('ROUTE_PERMISSION_CATALOG');

        $seeded = collect($catalog)->keyBy(
            static fn (array $item): string => strtoupper($item['method']).' '.$item['uri_pattern']
        );
        $workflowRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(static fn ($route): bool => str_starts_with((string) $route->getName(), 'system.workflows.'));

        self::assertCount(24, $workflowRoutes);

        foreach ($workflowRoutes as $route) {
            $method = collect($route->methods())->first(static fn (string $candidate): bool => $candidate !== 'HEAD');
            $key = strtoupper((string) $method).' '.$route->uri();
            $expectedPermission = collect($route->gatherMiddleware())
                ->first(static fn (string $middleware): bool => str_starts_with($middleware, 'permission:'));

            self::assertArrayHasKey($key, $seeded, "Missing IAM route-permission seed for [{$key}].");
            self::assertSame(
                str_replace('permission:', '', (string) $expectedPermission),
                $seeded[$key]['permission_code'],
                "Permission mismatch for [{$key}]."
            );
        }
    }
}
