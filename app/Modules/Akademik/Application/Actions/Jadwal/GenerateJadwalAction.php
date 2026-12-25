<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Modules\Akademik\Application\Jobs\GenerateJadwalJob;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalGenerationTrackerService;
use Illuminate\Support\Str;

final readonly class GenerateJadwalAction
{
    public function __construct(
        private JadwalGenerationTrackerService $tracker,
    ) {}

    /**
     * @param  array{id_program_kuliah: array<int, int>, id_tahun_akademik: int, replace_existing: bool}  $payload
     * @return array<string, mixed>
     */
    public function execute(
        array $payload,
        string $actorId,
        ?string $requestId = null,
    ): array {
        $jobId = (string) Str::uuid();
        $state = $this->tracker->create($jobId, $actorId);
        $dispatch = GenerateJadwalJob::dispatch($jobId, $payload, $requestId);

        $connection = trim((string) config('jadwal.generator.queue_connection', 'jadwal-generator'));
        $queue = trim((string) config('jadwal.generator.queue', 'jadwal-generator'));

        if ($connection !== '') {
            $dispatch->onConnection($connection);
        }

        if ($queue !== '') {
            $dispatch->onQueue($queue);
        }

        return $state;
    }
}
