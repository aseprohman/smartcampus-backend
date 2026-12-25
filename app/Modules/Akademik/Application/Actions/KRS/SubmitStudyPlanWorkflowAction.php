<?php

namespace App\Modules\Akademik\Application\Actions\KRS;

use App\Core\Workflow\Application\Services\WorkflowEngine;
use App\Modules\Akademik\Application\Workflow\StudyPlanWorkflowDefinition;

final readonly class SubmitStudyPlanWorkflowAction
{
    public function __construct(private WorkflowEngine $workflows) {}

    /** @param array<string, mixed> $context @return array<string, mixed> */
    public function execute(int $studyPlanId, int $requesterUserId, string $idempotencyKey, array $context = [], ?string $correlationId = null): array
    {
        $instance = $this->workflows->create(
            StudyPlanWorkflowDefinition::TEMPLATE_CODE,
            (string) $studyPlanId,
            $requesterUserId,
            $context,
            $idempotencyKey,
            $correlationId,
        );

        return $this->workflows->submit((string) $instance['id'], $requesterUserId, $idempotencyKey, $correlationId);
    }
}
