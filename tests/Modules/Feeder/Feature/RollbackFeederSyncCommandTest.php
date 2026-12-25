<?php

namespace Tests\Modules\Feeder\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class RollbackFeederSyncCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('feeder.fastapi.base_url', 'http://fast-api.test');
        config()->set('feeder.fastapi.poll_interval_ms', 0);
        config()->set('feeder.fastapi.max_wait_seconds', 5);
        config()->set('feeder.fastapi.hmac_enabled', false);
    }

    public function test_command_submits_and_waits_for_rollback(): void
    {
        Http::fakeSequence()
            ->push([
                'job_id' => 'rollback-job',
                'original_job_id' => 'apply-job',
                'status' => 'QUEUED',
            ], 202)
            ->push([
                'job_id' => 'rollback-job',
                'status' => 'PARTIAL_SUCCESS',
                'progress' => [
                    'inserted_rows_deleted' => 2,
                    'updated_rows_restored' => 3,
                    'conflicts' => 1,
                    'failed' => 0,
                ],
            ]);

        $this->artisan('feeder:rollback', ['apply-job-id' => 'apply-job'])
            ->expectsOutputToContain('rollback queued job_id=rollback-job original_job_id=apply-job')
            ->expectsOutputToContain('rollback status=PARTIAL_SUCCESS delete=2 restore=3 conflict=1 failed=0')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'http://fast-api.test/feder/sync-jobs/apply-job/rollback');
        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === 'http://fast-api.test/feder/sync-jobs/rollback-job');
    }

    public function test_command_can_submit_without_waiting(): void
    {
        Http::fake([
            'http://fast-api.test/feder/sync-jobs/apply-job/rollback' => Http::response([
                'job_id' => 'rollback-job',
                'original_job_id' => 'apply-job',
                'status' => 'QUEUED',
            ], 202),
        ]);

        $this->artisan('feeder:rollback', [
            'apply-job-id' => 'apply-job',
            '--no-wait' => true,
        ])
            ->expectsOutputToContain('rollback queued job_id=rollback-job')
            ->assertSuccessful();

        Http::assertSentCount(1);
    }
}
