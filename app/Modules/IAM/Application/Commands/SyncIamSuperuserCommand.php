<?php

namespace App\Modules\IAM\Application\Commands;

use App\Modules\IAM\Application\Services\IamSuperAdminSyncService;
use Illuminate\Console\Command;
use RuntimeException;

final class SyncIamSuperuserCommand extends Command
{
    protected $signature = 'iam:sync:superuser';

    protected $description = 'Synchronize all active IAM permissions to the super_admin role and invalidate its user caches.';

    public function __construct(
        private readonly IamSuperAdminSyncService $service,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $summary = $this->service->sync();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line(json_encode($summary, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
