<?php

namespace App\Core\Workflow\Application\Services;

use App\Core\Workflow\Application\Registry\WorkflowActionRegistry;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;
use App\Core\Workflow\Domain\ValueObjects\SubjectReference;
use App\Core\Workflow\Domain\ValueObjects\WorkflowActionContext;
use App\Core\Workflow\Domain\ValueObjects\WorkflowActionResult;

final readonly class WorkflowActionExecutor
{
    public function __construct(private WorkflowActionRegistry $actions) {}

    /** @param array<string, mixed> $config @return array{action_code:string,execution:string,queue:string,retry:int} */
    public function validateConfiguration(array $config): array
    {
        $actionCode = trim((string) ($config['action_code'] ?? ''));
        $execution = (string) ($config['execution'] ?? 'sync');
        $queue = (string) ($config['queue'] ?? 'default');
        $retry = (int) ($config['retry'] ?? 0);
        if ($actionCode === '') {
            throw new WorkflowException('Action node requires action_code.', 'INVALID_WORKFLOW_ACTION');
        }
        if (! in_array($execution, ['sync', 'async'], true)) {
            throw new WorkflowException('Action execution must be sync or async.', 'INVALID_WORKFLOW_ACTION');
        }
        $queues = config('workflow.action_queues', ['default']);
        if (! is_array($queues) || ! in_array($queue, $queues, true)) {
            throw new WorkflowException('Action queue is not allowed.', 'INVALID_WORKFLOW_ACTION');
        }
        if ($retry < 0 || $retry > (int) config('workflow.max_action_retries', 10)) {
            throw new WorkflowException('Action retry is outside the allowed range.', 'INVALID_WORKFLOW_ACTION');
        }
        $handler = $this->actions->get($actionCode);
        $handler->validateConfig($config);

        return ['action_code' => $actionCode, 'execution' => $execution, 'queue' => $queue, 'retry' => $retry];
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, mixed>  $workflowContext
     */
    public function execute(
        object $instance,
        array $node,
        string $nodeInstanceId,
        int $attempt,
        ?int $actorUserId,
        ?string $correlationId,
        array $workflowContext,
    ): WorkflowActionResult {
        $config = is_array($node['config'] ?? null) ? $node['config'] : [];
        $normalized = $this->validateConfiguration($config);
        $handler = $this->actions->get($normalized['action_code']);

        return $handler->execute(new WorkflowActionContext(
            instanceId: (string) $instance->id,
            nodeInstanceId: $nodeInstanceId,
            nodeId: (string) $node['id'],
            nodeKey: (string) $node['node_key'],
            subject: new SubjectReference((string) $instance->subject_type, (string) $instance->subject_id),
            requesterUserId: (int) $instance->requester_user_id,
            actorUserId: $actorUserId,
            attempt: $attempt,
            idempotencyKey: implode(':', [(string) $instance->id, (string) $node['id'], (string) $attempt]),
            correlationId: $correlationId,
            workflowContext: $workflowContext,
            nodeConfig: $config,
        ));
    }
}
