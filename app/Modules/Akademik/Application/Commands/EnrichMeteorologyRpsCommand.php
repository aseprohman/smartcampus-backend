<?php

namespace App\Modules\Akademik\Application\Commands;

use App\Modules\Akademik\Application\Services\Readiness\MeteorologyRpsEnrichmentService;
use Illuminate\Console\Command;
use Throwable;

final class EnrichMeteorologyRpsCommand extends Command
{
    protected $signature = 'akademik:enrich-meteorology-rps {--dry-run : Validasi dan tampilkan cakupan tanpa mengubah data}';

    protected $description = 'Perkaya RPS Meteorologi dengan kasus lapangan, metode pembelajaran, aktivitas, dan asesmen berbasis CPMK/CPL.';

    public function __construct(
        private readonly MeteorologyRpsEnrichmentService $service,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $result = $this->service->enrich((bool) $this->option('dry-run'));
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
