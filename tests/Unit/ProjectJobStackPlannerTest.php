<?php

namespace Tests\Unit;

use App\Core\Application\Support\ProjectJobStackPlanner;
use Tests\TestCase;

final class ProjectJobStackPlannerTest extends TestCase
{
    public function test_builds_queue_and_scheduler_plan_with_default_connection(): void
    {
        config()->set('queue.default', 'redis');

        $plan = app(ProjectJobStackPlanner::class)->build();

        self::assertCount(2, $plan);
        self::assertSame('queue', $plan[0]['name']);
        self::assertSame(['queue:work', 'redis', '--tries=1', '--timeout=0'], $plan[0]['artisan']);
        self::assertSame('scheduler', $plan[1]['name']);
        self::assertSame(['schedule:work'], $plan[1]['artisan']);
    }

    public function test_builds_horizon_only_plan_when_queue_only_is_requested(): void
    {
        $planner = app(ProjectJobStackPlanner::class);

        $plan = $planner->build(
            queueOnly: true,
            useHorizon: true,
        );

        self::assertCount(1, $plan);
        self::assertSame('horizon', $plan[0]['name']);
        self::assertSame(['horizon'], $plan[0]['artisan']);
    }
}
