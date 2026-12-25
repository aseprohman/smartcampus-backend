<?php

namespace Tests\Feature\Mahasiswa;

use App\Modules\IAM\Infrastructure\Database\Seeders\IAMRoutePermissionSeeder;
use App\Modules\Keuangan\Presentation\Http\Controllers\Connector\PaymentGatewayWebhookController;
use App\Modules\Mahasiswa\Presentation\Http\Controllers\SelfService\StudentFinancePaymentController;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use Tests\TestCase;

final class StudentFinancePaymentRouteContractTest extends TestCase
{
    public function test_student_payment_routes_are_protected_and_catalogued(): void
    {
        $cases = [
            ['mahasiswa.me.finance.payment.context', 'GET', 'api/mahasiswa/me/finance/payment/context', 'mahasiswa.me.finance.show'],
            ['mahasiswa.me.finance.payment.quote', 'POST', 'api/mahasiswa/me/finance/payment/quote', 'mahasiswa.me.finance.payment.create'],
            ['mahasiswa.me.finance.payment.orders.store', 'POST', 'api/mahasiswa/me/finance/payment/orders', 'mahasiswa.me.finance.payment.create'],
            ['mahasiswa.me.finance.payment.orders.show', 'GET', 'api/mahasiswa/me/finance/payment/orders/{transactionId}', 'mahasiswa.me.finance.show'],
        ];
        $catalog = (new ReflectionClass(IAMRoutePermissionSeeder::class))
            ->getReflectionConstant('ROUTE_PERMISSION_CATALOG')?->getValue() ?? [];

        foreach ($cases as [$name, $method, $uri, $permission]) {
            $route = Route::getRoutes()->getByName($name);
            self::assertNotNull($route);
            self::assertSame(StudentFinancePaymentController::class, $route->getControllerClass());
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertContains('permission:'.$permission, $route->gatherMiddleware());
            self::assertContains(['method' => $method, 'uri_pattern' => $uri, 'permission_code' => $permission], $catalog);
        }
    }

    public function test_midtrans_webhook_is_public_but_rate_limited(): void
    {
        $route = Route::getRoutes()->getByName('keuangan.payment-gateway.midtrans.webhook');

        self::assertNotNull($route);
        self::assertSame(PaymentGatewayWebhookController::class, $route->getControllerClass());
        self::assertNotContains('auth:api', $route->gatherMiddleware());
        self::assertContains('throttle:120,1', $route->gatherMiddleware());
    }
}
