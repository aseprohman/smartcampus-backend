<?php

namespace Tests\Feature\Keuangan;

use App\Modules\Keuangan\Presentation\Http\Controllers\Tagihan\BiayaPerkuliahanGenerateController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class GenerateBiayaPerkuliahanRouteContractTest extends TestCase
{
    public function test_generate_routes_require_the_dedicated_finance_permission(): void
    {
        foreach ([
            'keuangan.tagihan.biaya-perkuliahan.update' => 'api/keuangan/tagihan/biaya-perkuliahan/{mahasiswaAccountId}/{komponenBiayaId}/{tahunAkademikId}',
            'keuangan.tagihan.biaya-perkuliahan.destroy' => 'api/keuangan/tagihan/biaya-perkuliahan/{mahasiswaAccountId}/{komponenBiayaId}/{tahunAkademikId}',
            'keuangan.tagihan.biaya-perkuliahan.bulk' => 'api/keuangan/tagihan/biaya-perkuliahan/bulk',
            'keuangan.tagihan.biaya-perkuliahan.generate.preview' => 'api/keuangan/tagihan/biaya-perkuliahan/generate/preview',
            'keuangan.tagihan.biaya-perkuliahan.generate' => 'api/keuangan/tagihan/biaya-perkuliahan/generate',
        ] as $name => $uri) {
            $route = Route::getRoutes()->getByName($name);

            self::assertNotNull($route);
            self::assertSame($uri, $route->uri());
            self::assertSame(BiayaPerkuliahanGenerateController::class, $route->getControllerClass());
            self::assertContains('auth:api', $route->gatherMiddleware());
            $expectedPermission = match ($name) {
                'keuangan.tagihan.biaya-perkuliahan.update' => 'permission:keuangan.tagihan.biaya_perkuliahan.update',
                'keuangan.tagihan.biaya-perkuliahan.destroy' => 'permission:keuangan.tagihan.biaya_perkuliahan.destroy',
                default => 'permission:keuangan.tagihan.biaya_perkuliahan.generate',
            };
            self::assertContains($expectedPermission, $route->gatherMiddleware());
        }
    }
}
