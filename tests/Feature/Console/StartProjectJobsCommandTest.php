<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

final class StartProjectJobsCommandTest extends TestCase
{
    public function test_dry_run_prefers_horizon_on_redis_and_lists_scheduler(): void
    {
        config()->set('queue.default', 'redis');
        config()->set('iam.web_monitoring.packages.horizon.enabled', true);

        $exitCode = Artisan::call('core:background:start', [
            '--dry-run' => true,
        ]);

        $output = Artisan::output();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('[horizon]', $output);
        self::assertStringContainsString('horizon', $output);
        self::assertStringContainsString('[scheduler]', $output);
        self::assertStringContainsString('schedule:work', $output);
    }

    public function test_queue_worker_option_overrides_automatic_horizon_selection(): void
    {
        config()->set('queue.default', 'redis');
        config()->set('iam.web_monitoring.packages.horizon.enabled', true);

        $exitCode = Artisan::call('project:jobs:start', [
            '--dry-run' => true,
            '--queue-worker' => true,
        ]);

        $output = Artisan::output();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('[queue]', $output);
        self::assertStringContainsString('queue:work redis --tries=1 --timeout=0', $output);
    }

    public function test_conflicting_scope_flags_are_rejected(): void
    {
        $exitCode = Artisan::call('core:background:start', [
            '--queue-only' => true,
            '--scheduler-only' => true,
        ]);

        $output = Artisan::output();

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('cannot be used together', $output);
    }
}
