<?php

namespace Tests\Unit;

use App\Modules\PMB\Presentation\Http\Controllers\Register\DokumenController;
use App\Modules\PMB\Presentation\Http\Controllers\Register\SekolahController;
use ReflectionMethod;
use Tests\TestCase;

final class PmbRegisterFlatRouteTest extends TestCase
{
    public function test_dokumen_routes_no_longer_contain_calon_id_path_parameter(): void
    {
        $this->assertCrudRouteUris('pmb.register.dokumen', 'api/pmb/register/dokumen', 'calonDokumenId');
        $this->assertControllerHasNoCalonIdParameter(DokumenController::class);
    }

    public function test_sekolah_routes_no_longer_contain_calon_id_path_parameter(): void
    {
        $this->assertCrudRouteUris('pmb.register.sekolah', 'api/pmb/register/sekolah', 'sekolahId');
        $this->assertControllerHasNoCalonIdParameter(SekolahController::class);
    }

    private function assertCrudRouteUris(string $routePrefix, string $uriPrefix, string $resourceParameter): void
    {
        $routes = app('router')->getRoutes();

        self::assertSame($uriPrefix, $routes->getByName("{$routePrefix}.index")?->uri());
        self::assertSame($uriPrefix, $routes->getByName("{$routePrefix}.store")?->uri());
        self::assertSame("{$uriPrefix}/{{$resourceParameter}}", $routes->getByName("{$routePrefix}.show")?->uri());
        self::assertSame("{$uriPrefix}/{{$resourceParameter}}", $routes->getByName("{$routePrefix}.update")?->uri());
        self::assertSame("{$uriPrefix}/{{$resourceParameter}}", $routes->getByName("{$routePrefix}.destroy")?->uri());
    }

    /**
     * @param  class-string  $controller
     */
    private function assertControllerHasNoCalonIdParameter(string $controller): void
    {
        foreach (['index', 'show', 'store', 'update', 'destroy'] as $method) {
            $parameterNames = array_map(
                static fn (\ReflectionParameter $parameter): string => $parameter->getName(),
                (new ReflectionMethod($controller, $method))->getParameters(),
            );

            self::assertNotContains('calonId', $parameterNames);
        }
    }
}
