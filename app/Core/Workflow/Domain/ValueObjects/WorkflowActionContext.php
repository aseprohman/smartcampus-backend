<?php

namespace App\Core\Workflow\Domain\ValueObjects;

final readonly class WorkflowActionContext
{
    /**
     * @param  array<string, mixed>  $workflowContext
     * @param  array<string, mixed>  $nodeConfig
     */
    public function __construct(
        public string $instanceId,
        public string $nodeInstanceId,
        public string $nodeId,
        public string $nodeKey,
        public SubjectReference $subject,
        public int $requesterUserId,
        public ?int $actorUserId,
        public int $attempt,
        public string $idempotencyKey,
        public ?string $correlationId,
        public array $workflowContext,
        public array $nodeConfig,
    ) {}
}
