<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Modules\Akademik\Application\Services\Jadwal\JadwalGenerationTrackerService;

final readonly class GetGenerateJadwalResultAction
{
    public function __construct(
        private JadwalGenerationTrackerService $tracker,
    ) {}

    /** @return array<string, mixed> */
    public function execute(string $jobId, string $actorId): array
    {
        return $this->tracker->findForActor($jobId, $actorId);
    }
}
