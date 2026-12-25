<?php

namespace Tests\Feature\Mahasiswa;

use App\Modules\IAM\Infrastructure\Database\Seeders\IAMRoutePermissionSeeder;
use App\Modules\Mahasiswa\Presentation\Http\Controllers\SelfService\StudentSelfServiceController;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Tests\TestCase;

final class StudentSelfServiceRouteContractTest extends TestCase
{
    public function test_study_plan_routes_are_registered_in_the_iam_permission_catalog(): void
    {
        $catalog = (new ReflectionClass(IAMRoutePermissionSeeder::class))
            ->getReflectionConstant('ROUTE_PERMISSION_CATALOG')
            ?->getValue() ?? [];

        foreach ([
            ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/study-plan', 'permission_code' => 'mahasiswa.me.schedule.index'],
            ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/study-plan', 'permission_code' => 'mahasiswa.me.schedule.index'],
            ['method' => 'GET', 'uri_pattern' => 'api/mahasiswa/me/study-plan/classes', 'permission_code' => 'mahasiswa.me.schedule.index'],
            ['method' => 'POST', 'uri_pattern' => 'api/mahasiswa/me/study-plan/courses', 'permission_code' => 'mahasiswa.me.schedule.index'],
            ['method' => 'DELETE', 'uri_pattern' => 'api/mahasiswa/me/study-plan/courses/{studyPlanCourseId}', 'permission_code' => 'mahasiswa.me.schedule.index'],
        ] as $expected) {
            self::assertContains($expected, $catalog);
        }
    }

    #[DataProvider('routeProvider')]
    public function test_self_service_routes_require_authentication_and_permission(
        string $routeName,
        string $uri,
        string $permission,
    ): void {
        $route = Route::getRoutes()->getByName($routeName);

        self::assertNotNull($route);
        self::assertSame($uri, $route->uri());
        self::assertSame(StudentSelfServiceController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:'.$permission, $route->gatherMiddleware());
    }

    /** @return array<string, array{string, string, string}> */
    public static function routeProvider(): array
    {
        return [
            'context' => ['mahasiswa.me.context.show', 'api/mahasiswa/me/context', 'mahasiswa.me.context.show'],
            'schedule' => ['mahasiswa.me.schedule.index', 'api/mahasiswa/me/schedule', 'mahasiswa.me.schedule.index'],
            'schedule widget' => ['mahasiswa.me.schedule.widget', 'api/mahasiswa/me/schedule/widget', 'mahasiswa.me.schedule.index'],
            'schedule classes' => ['mahasiswa.me.schedule.classes', 'api/mahasiswa/me/schedule/classes', 'mahasiswa.me.schedule.index'],
            'study plan' => ['mahasiswa.me.study-plan.show', 'api/mahasiswa/me/study-plan', 'mahasiswa.me.schedule.index'],
            'study plan store' => ['mahasiswa.me.study-plan.store', 'api/mahasiswa/me/study-plan', 'mahasiswa.me.schedule.index'],
            'study plan classes' => ['mahasiswa.me.study-plan.classes', 'api/mahasiswa/me/study-plan/classes', 'mahasiswa.me.schedule.index'],
            'study plan courses store' => ['mahasiswa.me.study-plan.courses.store', 'api/mahasiswa/me/study-plan/courses', 'mahasiswa.me.schedule.index'],
            'study plan courses delete' => ['mahasiswa.me.study-plan.courses.delete', 'api/mahasiswa/me/study-plan/courses/{studyPlanCourseId}', 'mahasiswa.me.schedule.index'],
            'midterms' => ['mahasiswa.me.schedule.midterms', 'api/mahasiswa/me/schedule/midterms', 'mahasiswa.me.schedule.midterms'],
            'finals' => ['mahasiswa.me.schedule.finals', 'api/mahasiswa/me/schedule/finals', 'mahasiswa.me.schedule.finals'],
            'calendar' => ['mahasiswa.me.calendar.index', 'api/mahasiswa/me/calendar', 'mahasiswa.me.calendar.index'],
            'calendar records' => ['mahasiswa.me.calendar.records', 'api/mahasiswa/me/calendar/records', 'mahasiswa.me.calendar.index'],
            'profile show' => ['mahasiswa.me.profile.show', 'api/mahasiswa/me/profile', 'mahasiswa.me.profile.show'],
            'profile detail' => ['mahasiswa.me.profile.detail', 'api/mahasiswa/me/profile/detail', 'mahasiswa.me.profile.show'],
            'profile update' => ['mahasiswa.me.profile.update', 'api/mahasiswa/me/profile', 'mahasiswa.me.profile.update'],
            'family show' => ['mahasiswa.me.family.show', 'api/mahasiswa/me/family', 'mahasiswa.me.family.show'],
            'family update' => ['mahasiswa.me.family.update', 'api/mahasiswa/me/family', 'mahasiswa.me.family.update'],
            'schools index' => ['mahasiswa.me.schools.index', 'api/mahasiswa/me/schools', 'mahasiswa.me.schools.index'],
            'schools store' => ['mahasiswa.me.schools.store', 'api/mahasiswa/me/schools', 'mahasiswa.me.schools.store'],
            'schools update' => ['mahasiswa.me.schools.update', 'api/mahasiswa/me/schools/{schoolRef}', 'mahasiswa.me.schools.update'],
            'schools delete' => ['mahasiswa.me.schools.delete', 'api/mahasiswa/me/schools/{schoolRef}', 'mahasiswa.me.schools.delete'],
            'documents index' => ['mahasiswa.me.documents.index', 'api/mahasiswa/me/documents', 'mahasiswa.me.documents.index'],
            'document categories' => ['mahasiswa.me.documents.categories', 'api/mahasiswa/me/documents/categories', 'mahasiswa.me.documents.index'],
            'documents store' => ['mahasiswa.me.documents.store', 'api/mahasiswa/me/documents', 'mahasiswa.me.documents.store'],
            'documents replace' => ['mahasiswa.me.documents.replace', 'api/mahasiswa/me/documents/{documentRef}/replace', 'mahasiswa.me.documents.update'],
            'documents delete' => ['mahasiswa.me.documents.delete', 'api/mahasiswa/me/documents/{documentRef}', 'mahasiswa.me.documents.delete'],
            'password update' => ['mahasiswa.me.password.update', 'api/mahasiswa/me/password', 'mahasiswa.me.password.update'],
            'finance' => ['mahasiswa.me.finance.show', 'api/mahasiswa/me/finance', 'mahasiswa.me.finance.show'],
            'payment history' => ['mahasiswa.me.finance.payments.index', 'api/mahasiswa/me/finance/payments', 'mahasiswa.me.finance.show'],
            'payment components' => ['mahasiswa.me.finance.payments.components', 'api/mahasiswa/me/finance/payments/{paymentId}/components', 'mahasiswa.me.finance.show'],
            'payment requirements' => ['mahasiswa.me.finance.payment-requirements.show', 'api/mahasiswa/me/finance/payment-requirements', 'mahasiswa.me.finance.show'],
            'study results' => ['mahasiswa.me.study-results.index', 'api/mahasiswa/me/study-results', 'mahasiswa.me.study_results.index'],
            'study result summary' => ['mahasiswa.me.study-results.summary', 'api/mahasiswa/me/study-results/summary', 'mahasiswa.me.study_results.index'],
            'study result courses' => ['mahasiswa.me.study-results.courses', 'api/mahasiswa/me/study-results/courses', 'mahasiswa.me.study_results.index'],
            'transfer credits' => ['mahasiswa.me.transfer-credits.index', 'api/mahasiswa/me/transfer-credits', 'mahasiswa.me.transfer_credits.index'],
            'transcript' => ['mahasiswa.me.transcript.show', 'api/mahasiswa/me/transcript', 'mahasiswa.me.transcript.show'],
            'notifications' => ['mahasiswa.me.notifications.index', 'api/mahasiswa/me/notifications', 'mahasiswa.me.notifications.index'],
            'notifications read all' => ['mahasiswa.me.notifications.read-all', 'api/mahasiswa/me/notifications/read-all', 'mahasiswa.me.notifications.update'],
            'notification read' => ['mahasiswa.me.notifications.read', 'api/mahasiswa/me/notifications/{notificationRef}/read', 'mahasiswa.me.notifications.update'],
        ];
    }
}
