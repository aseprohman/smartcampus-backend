<?php

namespace Tests\Unit;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\Akademik\Application\Actions\Jadwal\GenerateJadwalAction;
use App\Modules\Akademik\Application\Jobs\GenerateJadwalJob;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalGenerationTrackerService;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalGeneratorService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class JadwalGenerationAsyncTest extends TestCase
{
    private JadwalGenerationTrackerService $tracker;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('jadwal.generator.job_store', 'array');
        config()->set('jadwal.generator.queue_connection', 'jadwal-generator');
        config()->set('jadwal.generator.queue', 'jadwal-generator');
        config()->set('jadwal.generator.retry_times', 0);
        config()->set('python.base_url', 'http://fastapi.test');
        Cache::store('array')->flush();
        $this->tracker = new JadwalGenerationTrackerService;
    }

    public function test_generate_action_queues_job_and_returns_tracking_state(): void
    {
        Queue::fake();

        $result = (new GenerateJadwalAction($this->tracker))->execute(
            $this->payload(),
            'actor-123',
            'request-123',
        );

        self::assertSame('QUEUED', $result['status']);
        self::assertIsString($result['job_id']);
        self::assertNull($result['result']);
        self::assertNull($result['error']);

        Queue::assertPushed(GenerateJadwalJob::class, function (GenerateJadwalJob $job) use ($result): bool {
            return $job->trackingId === $result['job_id']
                && $job->payload === $this->payload()
                && $job->correlationId === 'request-123'
                && $job->connection === 'jadwal-generator'
                && $job->queue === 'jadwal-generator';
        });
    }

    public function test_job_stores_successful_python_result_for_polling(): void
    {
        $jobId = '11111111-1111-4111-8111-111111111111';
        $expected = ['status' => 'SUCCESS', 'assignments' => 187];
        $this->tracker->create($jobId, 'actor-123');

        Http::fake([
            'http://fastapi.test/akademik/jadwal/commit' => Http::response($expected),
        ]);

        (new GenerateJadwalJob($jobId, $this->payload(), 'request-123'))->handle(
            new JadwalGeneratorService,
            $this->tracker,
        );

        $state = $this->tracker->findForActor($jobId, 'actor-123');

        self::assertSame('SUCCEEDED', $state['status']);
        self::assertSame($expected, $state['result']);
        self::assertNull($state['error']);
        self::assertNotNull($state['started_at']);
        self::assertNotNull($state['finished_at']);
    }

    public function test_job_stores_business_error_for_polling(): void
    {
        $jobId = '22222222-2222-4222-8222-222222222222';
        $detail = [
            'message' => 'Generator did not produce a valid solution; nothing was persisted',
            'status' => 'INFEASIBLE',
            'violations' => [['rule_code' => 'MAX_DAILY_SKS_PER_CLASS_GROUP']],
        ];
        $this->tracker->create($jobId, 'actor-123');

        Http::fake([
            'http://fastapi.test/akademik/jadwal/commit' => Http::response(['detail' => $detail], 409),
        ]);

        (new GenerateJadwalJob($jobId, $this->payload(), 'request-123'))->handle(
            new JadwalGeneratorService,
            $this->tracker,
        );

        $state = $this->tracker->findForActor($jobId, 'actor-123');

        self::assertSame('FAILED', $state['status']);
        self::assertNull($state['result']);
        self::assertSame(409, $state['error']['http_status']);
        self::assertSame(ErrorCode::BUSINESS_RULE_VIOLATION->value, $state['error']['code']);
        self::assertSame($detail, $state['error']['errors']);
    }

    public function test_job_result_is_hidden_from_another_actor(): void
    {
        $jobId = '33333333-3333-4333-8333-333333333333';
        $this->tracker->create($jobId, 'actor-123');

        try {
            $this->tracker->findForActor($jobId, 'actor-456');
            self::fail('Expected ApiException was not thrown.');
        } catch (ApiException $exception) {
            self::assertSame(404, $exception->statusCode());
            self::assertSame(ErrorCode::NOT_FOUND->value, $exception->errorCode());
        }
    }

    /** @return array{id_program_kuliah: array<int, int>, id_tahun_akademik: int, replace_existing: bool} */
    private function payload(): array
    {
        return [
            'id_program_kuliah' => [215, 227],
            'id_tahun_akademik' => 55,
            'replace_existing' => false,
        ];
    }
}
