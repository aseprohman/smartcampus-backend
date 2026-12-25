<?php

namespace Tests\Unit;

use App\Modules\Master\Application\Services\MPerguruanTinggiMutationService;
use App\Modules\Master\Infrastructure\Eloquent\MPerguruanTinggi;
use ReflectionClass;
use Tests\TestCase;

final class MPerguruanTinggiMutationServiceTest extends TestCase
{
    public function test_make_filled_returns_new_model_with_attributes_applied(): void
    {
        $service = new MPerguruanTinggiMutationService();

        $model = $service->makeFilled([
            'kode' => 'PT-001',
            'nama_pt' => 'Universitas Contoh',
            'nama_singkat' => 'UC',
            'id_feeder' => ' feeder-1 ',
        ]);

        self::assertInstanceOf(MPerguruanTinggi::class, $model);
        self::assertSame('PT-001', $model->kode);
        self::assertSame('Universitas Contoh', $model->nama_pt);
        self::assertSame('UC', $model->nama_singkat);
        self::assertSame('feeder-1', $model->id_feeder);
    }

    public function test_make_filled_creates_new_instance_each_time(): void
    {
        $service = new MPerguruanTinggiMutationService();

        $first = $service->makeFilled(['kode' => 'PT-001']);
        $second = $service->makeFilled(['kode' => 'PT-002']);

        self::assertNotSame($first, $second);
        self::assertSame('PT-001', $first->kode);
        self::assertSame('PT-002', $second->kode);
    }

    public function test_model_class_is_kept_as_internal_constant(): void
    {
        $reflection = new ReflectionClass(MPerguruanTinggiMutationService::class);

        self::assertTrue($reflection->hasConstant('MODEL_CLASS'));
        self::assertSame(MPerguruanTinggi::class, $reflection->getConstant('MODEL_CLASS'));
    }
}
