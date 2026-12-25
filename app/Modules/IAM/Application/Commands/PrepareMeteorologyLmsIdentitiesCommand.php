<?php

namespace App\Modules\IAM\Application\Commands;

use App\Modules\IAM\Application\Services\MeteorologyLmsIdentityReadinessService;
use Illuminate\Console\Command;
use Throwable;

final class PrepareMeteorologyLmsIdentitiesCommand extends Command
{
    protected $signature = 'iam:prepare-meteorology-lms-identities
        {--dry-run : Audit target tanpa membuat atau mengubah akun IAM}';

    protected $description = 'Siapkan akun development, mapping identitas, dan role untuk pengujian LMS Meteorologi.';

    public function __construct(
        private readonly MeteorologyLmsIdentityReadinessService $service,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $password = $dryRun ? null : $this->secret('Password development untuk seluruh akun target');

        try {
            $result = $this->service->prepare($password, $dryRun);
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
