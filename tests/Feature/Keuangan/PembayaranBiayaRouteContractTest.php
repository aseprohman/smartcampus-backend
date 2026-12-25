<?php

namespace Tests\Feature\Keuangan;

use App\Modules\Keuangan\Presentation\Http\Controllers\Tagihan\PembayaranBiayaController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class PembayaranBiayaRouteContractTest extends TestCase
{
    public function test_payment_read_routes_share_the_finance_permission(): void
    {
        foreach (['index', 'summary', 'components'] as $action) {
            $route = Route::getRoutes()->getByName("keuangan.tagihan.pembayaran-biaya.{$action}");
            self::assertNotNull($route);
            self::assertSame(PembayaranBiayaController::class, $route->getControllerClass());
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertContains('permission:keuangan.tagihan.pembayaran_biaya.index', $route->gatherMiddleware());
        }
    }

    public function test_payment_form_routes_use_store_permission(): void
    {
        foreach (['form-context', 'students', 'student', 'receivables', 'store'] as $action) {
            $route = Route::getRoutes()->getByName("keuangan.tagihan.pembayaran-biaya.{$action}");
            self::assertNotNull($route);
            self::assertSame(PembayaranBiayaController::class, $route->getControllerClass());
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertContains('permission:keuangan.tagihan.pembayaran_biaya.store', $route->gatherMiddleware());
        }
    }
}
