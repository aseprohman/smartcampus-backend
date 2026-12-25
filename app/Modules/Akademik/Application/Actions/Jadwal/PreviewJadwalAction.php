<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Modules\Akademik\Application\Services\Jadwal\JadwalGeneratorService;

final readonly class PreviewJadwalAction
{
    public function __construct(
        private JadwalGeneratorService $generator,
    ) {}

    /**
     * @param  array{id_program_kuliah: array<int, int>, id_tahun_akademik: int, replace_existing: bool}  $payload
     * @return array<string, mixed>
     */
    public function execute(
        array $payload,
        ?string $requestId = null,
    ): array {
        return $this->generator->previewJadwal($payload, $requestId);
    }
}
