<?php

namespace Tests\Feature\Keuangan;

use App\Modules\Keuangan\Presentation\Http\Controllers\Seting\PaymentChannelController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class PaymentChannelLibraryRouteContractTest extends TestCase
{
    public function test_library_catalog_route_uses_payment_channel_read_permission(): void
    {
        $route = Route::getRoutes()->getByName('keuangan.seting.payment-channel.libraries');

        self::assertNotNull($route);
        self::assertSame('api/keuangan/seting/payment-channel/libraries', $route->uri());
        self::assertSame(PaymentChannelController::class, $route->getControllerClass());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:keuangan.seting.payment_channel.index', $route->gatherMiddleware());
    }
}
