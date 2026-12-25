<?php

namespace Tests\Feature\Akademik;

use App\Modules\IAM\Infrastructure\Database\Seeders\IAMRoutePermissionSeeder;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use Tests\TestCase;

final class KrsWorkflowSubmissionRouteTest extends TestCase
{
    public function test_krs_workflow_submission_route_is_protected_and_seeded(): void
    {
        $route = Route::getRoutes()->getByName('akademik.krs.register.submit-workflow');

        self::assertNotNull($route);
        self::assertSame('api/akademik/krs/register/{krsMahasiswaId}/submit-workflow', $route->uri());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:akademik.krs.register.submit', $route->gatherMiddleware());

        $catalog = (new ReflectionClass(IAMRoutePermissionSeeder::class))
            ->getConstant('ROUTE_PERMISSION_CATALOG');
        self::assertContains([
            'method' => 'POST',
            'uri_pattern' => 'api/akademik/krs/register/{krsMahasiswaId}/submit-workflow',
            'permission_code' => 'akademik.krs.register.submit',
        ], $catalog);
    }
}
