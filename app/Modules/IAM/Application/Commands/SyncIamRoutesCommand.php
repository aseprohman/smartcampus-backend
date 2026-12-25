<?php

namespace App\Modules\IAM\Application\Commands;

use App\Modules\IAM\Application\Services\IamRouteSyncService;
use Illuminate\Console\Command;

final class SyncIamRoutesCommand extends Command
{
    protected $signature = 'iam:routes:sync {module? : Batasi sinkronisasi ke module tertentu}';

    protected $description = 'Synchronize real codebase routes into iam_routes.';

    public function __construct(
        private readonly IamRouteSyncService $service,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $summary = $this->service->sync($this->argument('module'));

        $this->line(json_encode($summary, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
