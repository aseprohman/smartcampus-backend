<?php

namespace App\Modules\Akademik\Application\Commands;

use App\Modules\Akademik\Application\Services\Readiness\MeteorologyLmsAcademicReadinessService;
use Illuminate\Console\Command;
use Throwable;

final class PrepareMeteorologyLmsAcademicDataCommand extends Command
{
    protected $signature = 'akademik:prepare-meteorology-lms {--dry-run : Tampilkan rencana tanpa mengubah data}';

    protected $description = 'Lengkapi periode, rombel, KRS, dan RPS Meteorologi sebagai source data integrasi LMS.';

    public function __construct(
        private readonly MeteorologyLmsAcademicReadinessService $service,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $result = $this->service->prepare((bool) $this->option('dry-run'));
        } catch (Throwable $exception) {
            report($exception);
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line(json_encode(
            $result,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ));

        return self::SUCCESS;
    }
}
