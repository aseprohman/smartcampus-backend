<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Modules\Akademik\Application\Services\Jadwal\JadwalGeneratorService;

final readonly class PrepareJadwalConfigAction
{
    public function __construct(
        private JadwalGeneratorService $generator,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(?string $requestId = null): array
    {
        return $this->generator->prepareConfig($requestId);
    }
}
