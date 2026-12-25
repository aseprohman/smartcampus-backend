<?php

namespace App\Core\Workflow\Application\Jobs;

use App\Core\Workflow\Application\Services\WorkflowEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class ExecuteWorkflowActionJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 300;

    public int $tries = 11;

    public function __construct(
        public readonly string $nodeInstanceId,
        public readonly ?string $correlationId = null,
    ) {}

    public function handle(WorkflowEngine $engine): void
    {
        $result = $engine->executeQueuedAction($this->nodeInstanceId, $this->correlationId, $this->attempts());
        if ($result === 'retry') {
            $this->release(min(60, max(5, $this->attempts() * 5)));
        }
    }
}
