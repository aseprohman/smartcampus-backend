<?php

namespace App\Core\Workflow\Domain\Contracts;

use App\Core\Workflow\Domain\ValueObjects\WorkflowActionContext;
use App\Core\Workflow\Domain\ValueObjects\WorkflowActionResult;

interface WorkflowActionHandlerInterface
{
    public function code(): string;

    /** @param array<string, mixed> $config */
    public function validateConfig(array $config): void;

    public function execute(WorkflowActionContext $context): WorkflowActionResult;
}
