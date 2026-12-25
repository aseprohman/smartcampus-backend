<?php

namespace App\Core\Workflow\Domain\ValueObjects;

final readonly class WorkflowHookContext
{
    /** @param array<string, mixed> $workflowContext */
    public function __construct(
        public string $instanceId,
        public SubjectReference $subject,
        public int $requesterUserId,
        public ?int $actorUserId,
        public array $workflowContext,
        public WorkflowSubjectSnapshot $subjectSnapshot,
    ) {}
}
