<?php

namespace App\Core\Workflow\Application\Services;

use App\Core\Workflow\Domain\Contracts\WorkflowRepositoryInterface;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;

final readonly class WorkflowQueryService
{
    public function __construct(private WorkflowRepositoryInterface $repository) {}

    /** @return array<string, mixed> */
    public function detail(string $instanceId): array
    {
        return $this->repository->instanceDetail($instanceId)
            ?? throw new WorkflowException('Workflow instance not found.', 'WORKFLOW_INSTANCE_NOT_FOUND', 404);
    }

    /** @return array<string, mixed> */
    public function inbox(int $actorUserId, int $page = 1, int $perPage = 20): array
    {
        return $this->repository->inbox($actorUserId, max(1, $page), min(100, max(1, $perPage)));
    }
}
