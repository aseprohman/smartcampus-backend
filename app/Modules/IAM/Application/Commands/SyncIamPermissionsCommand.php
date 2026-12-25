<?php

namespace App\Modules\IAM\Application\Commands;

use App\Modules\IAM\Application\Services\IamPermissionSyncService;
use Illuminate\Console\Command;

final class SyncIamPermissionsCommand extends Command
{
    protected $signature = 'iam:permissions:sync';

    protected $description = 'Resynchronize generated iam_permissions from protected codebase routes.';

    public function __construct(
        private readonly IamPermissionSyncService $service,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $summary = $this->service->sync();

        $this->line(json_encode($summary, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
