<?php

namespace Tests\Feature\Mahasiswa;

use App\Modules\IAM\Infrastructure\Database\Seeders\IAMRoutePermissionSeeder;
use App\Modules\Mahasiswa\Presentation\Http\Controllers\SelfService\StudentActivityController;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Tests\TestCase;

final class StudentActivityRouteContractTest extends TestCase
{
    #[DataProvider('routeProvider')]
    public function test_activity_routes_are_scoped_and_permission_protected(string $routeName, string $uri, string $permission): void
    {
        $route = Route::getRoutes()->getByName($routeName);

        self::assertNotNull($route);
        self::assertSame($uri, $route->uri());
        self::assertSame(StudentActivityController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:'.$permission, $route->gatherMiddleware());
    }

    public function test_activity_routes_are_registered_in_the_iam_catalog(): void
    {
        $catalog = (new ReflectionClass(IAMRoutePermissionSeeder::class))
            ->getReflectionConstant('ROUTE_PERMISSION_CATALOG')?->getValue() ?? [];

        self::assertContains([
            'method' => 'POST',
            'uri_pattern' => 'api/mahasiswa/me/activities',
            'permission_code' => 'mahasiswa.me.activities.create',
        ], $catalog);
        self::assertContains([
            'method' => 'GET',
            'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/personnel',
            'permission_code' => 'mahasiswa.me.activities.index',
        ], $catalog);
        self::assertContains([
            'method' => 'GET',
            'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/advisors',
            'permission_code' => 'mahasiswa.me.activities.index',
        ], $catalog);
        self::assertContains([
            'method' => 'POST',
            'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/logbooks',
            'permission_code' => 'mahasiswa.me.activities.manage',
        ], $catalog);
        self::assertContains([
            'method' => 'POST',
            'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/logbooks/{logbookId}/documents',
            'permission_code' => 'mahasiswa.me.activities.manage',
        ], $catalog);
        self::assertContains([
            'method' => 'POST',
            'uri_pattern' => 'api/mahasiswa/me/activities/{activityId}/reports',
            'permission_code' => 'mahasiswa.me.activities.manage',
        ], $catalog);
    }

    /** @return array<string, array{string, string, string}> */
    public static function routeProvider(): array
    {
        return [
            'index' => ['mahasiswa.me.activities.index', 'api/mahasiswa/me/activities', 'mahasiswa.me.activities.index'],
            'store' => ['mahasiswa.me.activities.store', 'api/mahasiswa/me/activities', 'mahasiswa.me.activities.create'],
            'personnel index' => ['mahasiswa.me.activities.personnel.index', 'api/mahasiswa/me/activities/{activityId}/personnel', 'mahasiswa.me.activities.index'],
            'advisors index' => ['mahasiswa.me.activities.advisors.index', 'api/mahasiswa/me/activities/{activityId}/advisors', 'mahasiswa.me.activities.index'],
            'logbook store' => ['mahasiswa.me.activities.logbooks.store', 'api/mahasiswa/me/activities/{activityId}/logbooks', 'mahasiswa.me.activities.manage'],
            'logbook document index' => ['mahasiswa.me.activities.logbooks.documents.index', 'api/mahasiswa/me/activities/{activityId}/logbooks/{logbookId}/documents', 'mahasiswa.me.activities.manage'],
            'logbook document store' => ['mahasiswa.me.activities.logbooks.documents.store', 'api/mahasiswa/me/activities/{activityId}/logbooks/{logbookId}/documents', 'mahasiswa.me.activities.manage'],
            'logbook document update' => ['mahasiswa.me.activities.logbooks.documents.update', 'api/mahasiswa/me/activities/{activityId}/logbooks/{logbookId}/documents/{documentId}', 'mahasiswa.me.activities.manage'],
            'logbook document delete' => ['mahasiswa.me.activities.logbooks.documents.delete', 'api/mahasiswa/me/activities/{activityId}/logbooks/{logbookId}/documents/{documentId}', 'mahasiswa.me.activities.manage'],
            'report store' => ['mahasiswa.me.activities.reports.store', 'api/mahasiswa/me/activities/{activityId}/reports', 'mahasiswa.me.activities.manage'],
        ];
    }
}
