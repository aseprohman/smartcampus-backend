<?php

namespace App\Core\Workflow\Domain\ValueObjects;

final readonly class ActorResolutionContext
{
    /** @param array<string, mixed> $workflowContext */
    public function __construct(
        public string $instanceId,
        public SubjectReference $subject,
        public int $requesterUserId,
        public array $workflowContext,
        public string $nodeKey,
    ) {}

    /** @return array<string, mixed> */
    public function variables(): array
    {
        return [
            'instance_id' => $this->instanceId,
            'requester_user_id' => $this->requesterUserId,
            'subject' => ['type' => $this->subject->type, 'id' => $this->subject->id],
            'context' => $this->workflowContext,
            'node_key' => $this->nodeKey,
        ];
    }
}
