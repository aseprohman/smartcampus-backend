<?php

namespace Tests\Modules\Feeder\Unit;

use App\Modules\Feeder\Application\Services\FeederSyncOrchestratorService;
use App\Modules\Feeder\Infrastructure\Eloquent\FeederSyncRunItem;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

final class FeederSyncOrchestratorProgressTest extends TestCase
{
    public function test_apply_starts_at_the_apply_batch_boundary_without_losing_analysis_counts(): void
    {
        $item = new FeederSyncRunItem;
        $item->progress = [
            'candidate_insert' => 125,
            'candidate_update' => 25,
            'unchanged' => 350,
            'batches_total' => 4,
            'batches_succeeded' => 4,
            'batches_failed' => 0,
        ];
        $orchestrator = (new ReflectionClass(FeederSyncOrchestratorService::class))
            ->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(
            FeederSyncOrchestratorService::class,
            'progressForApply',
        );

        /** @var array<string, mixed> $progress */
        $progress = $method->invoke($orchestrator, $item, [
            'progress' => [
                'batches_total' => 4,
                'batches_queued' => 4,
            ],
        ]);

        self::assertSame(125, $progress['candidate_insert']);
        self::assertSame(25, $progress['candidate_update']);
        self::assertSame(350, $progress['unchanged']);
        self::assertSame(4, $progress['batches_total']);
        self::assertSame(4, $progress['batches_queued']);
        self::assertSame(0, $progress['batches_running']);
        self::assertSame(0, $progress['batches_succeeded']);
        self::assertSame(0, $progress['batches_failed']);
    }
}
