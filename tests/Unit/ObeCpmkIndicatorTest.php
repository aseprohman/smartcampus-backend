<?php

namespace Tests\Unit;

use App\Modules\Akademik\Application\Services\Kurikulum\ObeCpmkMutationService;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeCpmkSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeCpmkSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmk;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\BulkUpsertObeCpmkRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeCpmkRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeCpmkResource;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Validation\Factory;
use Tests\TestCase;

final class ObeCpmkIndicatorTest extends TestCase
{
    public function test_mutation_service_fills_and_normalizes_indikator(): void
    {
        $model = (new ObeCpmkMutationService)->makeFilled([
            'indikator' => '  Mampu menjelaskan konsep utama  ',
        ]);

        self::assertSame('Mampu menjelaskan konsep utama', $model->indikator);
        self::assertContains('indikator', $model->getFillable());
    }

    public function test_resource_exposes_indikator(): void
    {
        $model = new ObeCpmk;
        $model->forceFill([
            'id' => 1,
            'indikator' => 'Ketepatan analisis',
        ]);

        $payload = ObeCpmkResource::make($model)->resolve(new Request);

        self::assertSame('Ketepatan analisis', $payload['indikator']);
    }

    public function test_update_request_preserves_explicit_null_indikator(): void
    {
        $request = UpdateObeCpmkRequest::create('/', 'PATCH', [
            'indikator' => null,
        ]);

        $validator = $this->validator()->make($request->all(), $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails());
        self::assertArrayHasKey('indikator', $request->toData()->attributes);
        self::assertNull($request->toData()->attributes['indikator']);
    }

    public function test_update_request_rejects_indikator_longer_than_500_characters(): void
    {
        $request = UpdateObeCpmkRequest::create('/', 'PATCH', [
            'indikator' => str_repeat('a', 501),
        ]);

        $validator = $this->validator()->make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('indikator', $validator->errors()->toArray());
    }

    public function test_bulk_request_maps_indikator(): void
    {
        $request = BulkUpsertObeCpmkRequest::create('/', 'POST', [
            'items' => [
                ['indikator' => 'Konsistensi penerapan metode'],
            ],
        ]);

        $validator = $this->validator()->make($request->all(), $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails());
        self::assertSame('Konsistensi penerapan metode', $request->toData()[0]->attributes['indikator']);
    }

    public function test_indikator_is_searchable_and_sortable(): void
    {
        self::assertSame(
            ['target' => 'indikator', 'mode' => 'text'],
            ObeCpmkSearchCatalog::searchableMap()['indikator'],
        );
        self::assertSame('indikator', ObeCpmkSortCatalog::sortableMap()['indikator']);
    }

    private function validator(): Factory
    {
        return Container::getInstance()->make('validator');
    }
}
