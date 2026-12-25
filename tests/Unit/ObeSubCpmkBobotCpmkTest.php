<?php

namespace Tests\Unit;

use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeSubCpmkItemData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeSubCpmkMutationService;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeSubCpmkSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeSubCpmkSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeSubCpmk;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\BulkUpsertObeSubCpmkRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeSubCpmkRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeSubCpmkRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeSubCpmkResource;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Validation\Factory;
use Tests\TestCase;

final class ObeSubCpmkBobotCpmkTest extends TestCase
{
    public function test_mutation_service_fills_bobot_cpmk_and_model_casts_it_to_integer(): void
    {
        $model = (new ObeSubCpmkMutationService)->makeFilled([
            'id_obe_cpmk_cpl' => 15,
            'bobot_cpmk' => '25',
        ]);

        self::assertSame(15, $model->id_obe_cpmk_cpl);
        self::assertSame(25, $model->bobot_cpmk);
        self::assertContains('id_obe_cpmk_cpl', $model->getFillable());
        self::assertNotContains('id_obe_cpmk', $model->getFillable());
        self::assertContains('bobot_cpmk', $model->getFillable());
    }

    public function test_resource_exposes_bobot_cpmk_as_integer(): void
    {
        $model = new ObeSubCpmk;
        $model->forceFill([
            'id' => 1,
            'id_obe_cpmk_cpl' => 15,
            'bobot_cpmk' => '30',
        ]);

        $payload = ObeSubCpmkResource::make($model)->resolve(new Request);

        self::assertSame(15, $payload['id_obe_cpmk_cpl']);
        self::assertArrayNotHasKey('id_obe_cpmk', $payload);
        self::assertSame(30, $payload['bobot_cpmk']);
    }

    public function test_update_request_rejects_explicit_null_bobot_cpmk(): void
    {
        $request = UpdateObeSubCpmkRequest::create('/', 'PUT', [
            'bobot_cpmk' => null,
        ]);

        $validator = $this->validator()->make($request->all(), $request->rules());
        self::assertTrue($validator->fails());
        self::assertArrayHasKey('bobot_cpmk', $validator->errors()->toArray());
    }

    public function test_update_request_rejects_value_outside_postgresql_int2_range(): void
    {
        $request = UpdateObeSubCpmkRequest::create('/', 'PUT', [
            'bobot_cpmk' => 101,
        ]);

        $validator = $this->validator()->make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('bobot_cpmk', $validator->errors()->toArray());
    }

    public function test_bulk_request_maps_bobot_cpmk(): void
    {
        $request = BulkUpsertObeSubCpmkRequest::create('/', 'POST', [
            'items' => [
                ['bobot_cpmk' => 40],
            ],
        ]);

        $validator = $this->validator()->make($request->all(), $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails());
        self::assertSame(40, $request->toData()[0]->attributes['bobot_cpmk']);
    }

    public function test_bulk_request_maps_weight_update_payload(): void
    {
        $request = BulkUpsertObeSubCpmkRequest::create('/', 'POST', [
            'items' => [
                ['id' => 287, 'bobot_cpmk' => 50],
                ['id' => 291, 'bobot_cpmk' => 30],
                ['id' => 292, 'bobot_cpmk' => 20],
            ],
        ]);

        $request->setValidator($this->validator()->make($request->all(), [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.bobot_cpmk' => ['required', 'integer', 'min:1', 'max:100'],
        ]));

        self::assertSame(['287', '291', '292'], array_map(
            static fn (BulkUpsertObeSubCpmkItemData $item): ?string => $item->id,
            $request->toData(),
        ));
        self::assertSame([50, 30, 20], array_map(
            static fn (BulkUpsertObeSubCpmkItemData $item): mixed => $item->attributes['bobot_cpmk'] ?? null,
            $request->toData(),
        ));
    }

    public function test_bulk_request_rejects_weight_outside_allowed_range(): void
    {
        $request = BulkUpsertObeSubCpmkRequest::create('/', 'POST', [
            'items' => [
                ['bobot_cpmk' => 0],
            ],
        ]);

        $validator = $this->validator()->make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('items.0.bobot_cpmk', $validator->errors()->toArray());
    }

    public function test_bulk_route_is_protected_by_auth_and_bulk_permission(): void
    {
        $route = app('router')->getRoutes()->getByName('akademik.kurikulum.subcpmk.bulk');

        self::assertNotNull($route);
        self::assertSame(['POST'], $route->methods());
        self::assertSame('api/akademik/kurikulum/subcpmk/bulk', $route->uri());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:akademik.kurikulum.subcpmk.bulk', $route->gatherMiddleware());
    }

    public function test_bobot_cpmk_is_searchable_and_sortable(): void
    {
        self::assertSame(
            ['target' => 'bobot_cpmk', 'mode' => 'exact'],
            ObeSubCpmkSearchCatalog::searchableMap()['bobot_cpmk'],
        );
        self::assertSame('bobot_cpmk', ObeSubCpmkSortCatalog::sortableMap()['bobot_cpmk']);
    }

    public function test_cpmk_cpl_foreign_key_is_searchable_and_sortable(): void
    {
        self::assertSame(
            ['target' => 'id_obe_cpmk_cpl', 'mode' => 'exact'],
            ObeSubCpmkSearchCatalog::searchableMap()['id_obe_cpmk_cpl'],
        );
        self::assertSame(
            'id_obe_cpmk_cpl',
            ObeSubCpmkSortCatalog::sortableMap()['id_obe_cpmk_cpl'],
        );
    }

    public function test_request_contract_uses_cpmk_cpl_foreign_key(): void
    {
        $storeRules = (new StoreObeSubCpmkRequest)->rules();
        $updateRules = (new UpdateObeSubCpmkRequest)->rules();
        $bulkRules = (new BulkUpsertObeSubCpmkRequest)->rules();

        self::assertArrayHasKey('id_obe_cpmk_cpl', $storeRules);
        self::assertArrayNotHasKey('id_obe_cpmk', $storeRules);
        self::assertArrayHasKey('id_obe_cpmk_cpl', $updateRules);
        self::assertArrayNotHasKey('id_obe_cpmk', $updateRules);
        self::assertArrayHasKey('items.*.id_obe_cpmk_cpl', $bulkRules);
        self::assertArrayNotHasKey('items.*.id_obe_cpmk', $bulkRules);
    }

    private function validator(): Factory
    {
        return Container::getInstance()->make('validator');
    }
}
