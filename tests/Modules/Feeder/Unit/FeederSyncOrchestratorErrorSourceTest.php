<?php

namespace Tests\Modules\Feeder\Unit;

use App\Modules\Feeder\Application\Services\FeederSyncOrchestratorService;
use App\Modules\Feeder\Infrastructure\Eloquent\FeederSyncRunItem;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

final class FeederSyncOrchestratorErrorSourceTest extends TestCase
{
    public function test_apply_error_source_is_preferred_over_analysis_for_a_service_item(): void
    {
        $item = new FeederSyncRunItem;
        $item->id = '32adcb41-3e8f-4dcc-a771-dbf2044d4bbe';
        $item->tahun = 2024;
        $item->analysis_job_id = 'a1dce958-4f42-4f76-a359-4bbc268693a2';
        $item->apply_job_id = '2599e0f7-8e80-4463-9b55-7d17cfb0fd26';

        $method = new ReflectionMethod(FeederSyncOrchestratorService::class, 'errorSourceForItem');
        $source = $method->invoke(
            (new ReflectionClass(FeederSyncOrchestratorService::class))->newInstanceWithoutConstructor(),
            $item,
        );

        self::assertSame([
            'item_id' => '32adcb41-3e8f-4dcc-a771-dbf2044d4bbe',
            'job_id' => '2599e0f7-8e80-4463-9b55-7d17cfb0fd26',
            'job_kind' => 'APPLY',
            'tahun' => 2024,
        ], $source);
    }

    public function test_analysis_is_the_error_source_when_apply_was_not_started(): void
    {
        $item = new FeederSyncRunItem;
        $item->id = '6f217c6c-3f96-4d48-a049-25fc27d87a72';
        $item->analysis_job_id = '8f506afb-fac5-427f-acbe-6b4d235b1470';

        $method = new ReflectionMethod(FeederSyncOrchestratorService::class, 'errorSourceForItem');
        $source = $method->invoke(
            (new ReflectionClass(FeederSyncOrchestratorService::class))->newInstanceWithoutConstructor(),
            $item,
        );

        self::assertSame('8f506afb-fac5-427f-acbe-6b4d235b1470', $source['job_id']);
        self::assertSame('ANALYZE', $source['job_kind']);
        self::assertNull($source['tahun']);
    }
}
