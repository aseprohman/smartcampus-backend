<?php

namespace App\Modules\Akademik\Application\Jobs;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalGenerationTrackerService;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class GenerateJadwalJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout;

    public bool $failOnTimeout = true;

    /**
     * @param  array{id_program_kuliah: array<int, int>, id_tahun_akademik: int, replace_existing: bool}  $payload
     */
    public function __construct(
        public readonly string $trackingId,
        public readonly array $payload,
        public readonly ?string $correlationId = null,
    ) {
        $this->timeout = max((int) config('jadwal.generator.job_timeout', 330), 60);
    }

    public function handle(
        JadwalGeneratorService $generator,
        JadwalGenerationTrackerService $tracker,
    ): void {
        $tracker->markRunning($this->trackingId);

        try {
            $tracker->markSucceeded(
                $this->trackingId,
                $generator->generateJadwal($this->payload, $this->correlationId),
            );
        } catch (ApiException $exception) {
            $tracker->markFailed(
                $this->trackingId,
                $exception->getMessage(),
                $exception->statusCode(),
                $exception->errorCode() ?? ErrorCode::INTERNAL_SERVER_ERROR->value,
                $exception->errors(),
            );
        } catch (Throwable) {
            $this->markUnexpectedFailure($tracker);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->markUnexpectedFailure(app(JadwalGenerationTrackerService::class));
    }

    private function markUnexpectedFailure(JadwalGenerationTrackerService $tracker): void
    {
        $tracker->markFailed(
            $this->trackingId,
            'Schedule generation failed unexpectedly.',
            500,
            ErrorCode::INTERNAL_SERVER_ERROR->value,
        );
    }
}
