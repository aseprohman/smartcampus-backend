<?php

namespace App\Core\Workflow\Application\Services;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Workflow\Application\Jobs\ExecuteWorkflowActionJob;
use App\Core\Workflow\Application\Registry\WorkflowSubjectAdapterRegistry;
use App\Core\Workflow\Domain\Contracts\WorkflowRepositoryInterface;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;
use App\Core\Workflow\Domain\ValueObjects\SubjectReference;
use App\Core\Workflow\Domain\ValueObjects\WorkflowHookContext;
use Illuminate\Support\Facades\DB;
use Throwable;

final readonly class WorkflowEngine
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private WorkflowRepositoryInterface $repository,
        private WorkflowSubjectAdapterRegistry $adapters,
        private WorkflowNodeActivator $activator,
        private WorkflowTransitionRouter $router,
        private ApprovalPolicyEvaluator $approvalPolicies,
        private WorkflowActionExecutor $actionExecutor,
    ) {}

    /** @param array<string, mixed> $context @return array<string, mixed> */
    public function create(string $templateCode, string $subjectId, int $requesterUserId, array $context, string $idempotencyKey, ?string $correlationId = null): array
    {
        return $this->transactions->run(function () use ($templateCode, $subjectId, $requesterUserId, $context, $idempotencyKey, $correlationId): array {
            $existing = $this->repository->instanceIdByIdempotency($idempotencyKey);
            if ($existing !== null) {
                return $this->requireDetail($existing);
            }
            $version = $this->repository->publishedVersion($templateCode);
            if ($version === null) {
                throw new WorkflowException('Published workflow template not found.', 'WORKFLOW_TEMPLATE_NOT_FOUND', 404);
            }
            $subject = new SubjectReference((string) $version['subject_type'], $subjectId);
            $adapter = $this->adapters->get($subject->type);
            $snapshot = $adapter->lock($subject);
            $now = now();
            $instanceId = $this->repository->createInstance([
                'template_version_id' => (int) $version['id'],
                'subject_type' => $subject->type,
                'subject_id' => $subject->id,
                'requester_user_id' => $requesterUserId,
                'status' => 'draft',
                'context' => json_encode(array_merge($context, [
                    'subject_snapshot' => $snapshot->data,
                    '_workflow' => array_merge(is_array($context['_workflow'] ?? null) ? $context['_workflow'] : [], ['correlation_id' => $correlationId]),
                ]), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'idempotency_key' => $idempotencyKey,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->repository->recordEvent($instanceId, 'instance.created', $requesterUserId, null, [
                'template_code' => $templateCode, 'subject_type' => $subject->type, 'subject_id' => $subject->id,
            ], correlationId: $correlationId);

            return $this->requireDetail($instanceId);
        });
    }

    /** @return array<string, mixed> */
    public function submit(string $instanceId, int $actorUserId, string $idempotencyKey, ?string $correlationId = null): array
    {
        return $this->transactions->run(function () use ($instanceId, $actorUserId, $idempotencyKey, $correlationId): array {
            $instance = $this->requireLockedInstance($instanceId);
            if ($this->repository->eventExists($instanceId, $idempotencyKey)) {
                return $this->requireDetail($instanceId);
            }
            if (! in_array($instance->status, ['draft', 'rejected'], true)) {
                throw new WorkflowException('Only draft or rejected workflow can be submitted.', 'INVALID_WORKFLOW_STATE', 409);
            }
            if ((int) $instance->requester_user_id !== $actorUserId) {
                throw new WorkflowException('Only the requester can submit this workflow.', 'WORKFLOW_FORBIDDEN', 403);
            }
            $hook = $this->hookContext($instance, $actorUserId);
            $this->adapters->get((string) $instance->subject_type)->onSubmitted($hook);
            $this->repository->updateInstance($instanceId, [
                'status' => 'running', 'submitted_at' => now(), 'lock_version' => ((int) $instance->lock_version) + 1, 'updated_at' => now(),
            ]);
            $this->repository->recordEvent($instanceId, 'instance.submitted', $actorUserId, null, [], $idempotencyKey, $correlationId);
            $instance->status = 'running';
            $graph = $this->repository->graph((int) $instance->template_version_id);
            $start = collect($graph['nodes'] ?? [])->firstWhere('node_type', 'start');
            if (! is_array($start)) {
                throw new WorkflowException('Workflow start node is missing.', 'INVALID_WORKFLOW_TEMPLATE');
            }
            $this->processNodes($instance, [$start['id']], $graph, $actorUserId, correlationId: $correlationId);

            return $this->requireDetail($instanceId);
        });
    }

    /** @return array<string, mixed> */
    public function decide(string $assignmentId, int $actorUserId, string $decision, ?string $notes, string $idempotencyKey, ?string $correlationId = null): array
    {
        return $this->transactions->run(function () use ($assignmentId, $actorUserId, $decision, $notes, $idempotencyKey, $correlationId): array {
            if (! in_array($decision, ['approved', 'rejected'], true)) {
                throw new WorkflowException('Decision must be approved or rejected.', 'INVALID_DECISION');
            }
            $assignment = $this->repository->lockAssignment($assignmentId, $actorUserId);
            if ($assignment === null) {
                throw new WorkflowException('Pending workflow assignment not found for this actor.', 'ASSIGNMENT_NOT_FOUND', 404);
            }
            if ($this->repository->eventExists((string) $assignment->instance_id, $idempotencyKey)) {
                return $this->requireDetail((string) $assignment->instance_id);
            }
            if ($assignment->status !== 'pending' || $assignment->node_status !== 'active' || $assignment->instance_status !== 'running') {
                throw new WorkflowException('Workflow assignment is no longer actionable.', 'INVALID_ASSIGNMENT_STATE', 409);
            }
            $nodeConfig = is_array($assignment->node_config)
                ? $assignment->node_config
                : (json_decode((string) ($assignment->node_config ?? '{}'), true, flags: JSON_THROW_ON_ERROR) ?: []);
            if ($decision === 'rejected' && ($nodeConfig['reject_requires_notes'] ?? false) && trim((string) $notes) === '') {
                throw new WorkflowException('Rejection notes are required for this workflow node.', 'REJECTION_NOTES_REQUIRED', 422);
            }
            $this->repository->updateAssignment($assignmentId, [
                'status' => $decision, 'decision' => $decision, 'notes' => $notes, 'decided_at' => now(), 'updated_at' => now(),
            ]);
            $this->repository->recordEvent((string) $assignment->instance_id, "assignment.{$decision}", $actorUserId, (string) $assignment->node_instance_id, [
                'assignment_id' => $assignmentId, 'notes' => $notes,
            ], $idempotencyKey, $correlationId);

            $assignments = $this->repository->nodeAssignments((string) $assignment->node_instance_id);
            $resolvedOutcome = null;
            if ($decision === 'rejected' && $this->approvalPolicies->irreversiblyRejected((string) ($assignment->approval_policy ?? 'all'), $assignment->quorum_required, $assignments)) {
                $resolvedOutcome = 'rejected';
            } elseif ($this->approvalPolicies->approved((string) ($assignment->approval_policy ?? 'all'), $assignment->quorum_required, $assignments)) {
                $resolvedOutcome = 'approved';
            }
            if ($resolvedOutcome === null) {
                return $this->requireDetail((string) $assignment->instance_id);
            }

            $this->repository->cancelPendingAssignments((string) $assignment->node_instance_id, $assignmentId);
            $this->repository->updateNodeInstance((string) $assignment->node_instance_id, [
                'status' => $resolvedOutcome, 'result' => json_encode(['outcome' => $resolvedOutcome], JSON_THROW_ON_ERROR),
                'resolved_at' => now(), 'updated_at' => now(),
            ]);
            $this->repository->recordEvent((string) $assignment->instance_id, "node.{$resolvedOutcome}", $actorUserId, (string) $assignment->node_instance_id, [
                'node_key' => $assignment->node_key,
            ], correlationId: $correlationId);
            $instance = $this->requireLockedInstance((string) $assignment->instance_id);
            $graph = $this->repository->graph((int) $instance->template_version_id);
            $node = collect($graph['nodes'] ?? [])->firstWhere('id', (string) $assignment->node_id);
            if (! is_array($node)) {
                throw new WorkflowException('Workflow node definition not found.', 'INVALID_WORKFLOW_TEMPLATE');
            }
            if ($resolvedOutcome === 'rejected') {
                $this->repository->cancelActiveNodes((string) $instance->id, (string) $assignment->node_instance_id);
                $this->adapters->get((string) $instance->subject_type)->onRejected($this->hookContext($instance, $actorUserId));
            }
            $targets = $this->router->route($instance, $node, (string) $assignment->node_instance_id, $resolvedOutcome, $this->variables($instance, $resolvedOutcome));
            if ($resolvedOutcome === 'rejected' && $targets === []) {
                $this->repository->updateInstance((string) $instance->id, ['status' => 'rejected', 'updated_at' => now()]);
                $this->repository->recordEvent((string) $instance->id, 'instance.rejected', $actorUserId, (string) $assignment->node_instance_id, correlationId: $correlationId);
            } else {
                if ($resolvedOutcome === 'rejected' && ! $this->targetsEndWithOutcome($targets, $graph, 'rejected')) {
                    $this->adapters->get((string) $instance->subject_type)->onSubmitted($this->hookContext($instance, $actorUserId));
                }
                if ($resolvedOutcome === 'approved' && $this->targetsBeginPostApprovalPhase($targets, $graph)
                    && ! $this->repository->hasActiveApprovalNode((string) $instance->id)) {
                    $this->repository->updateInstance((string) $instance->id, ['status' => 'approved', 'updated_at' => now()]);
                    $this->repository->recordEvent((string) $instance->id, 'instance.approved', $actorUserId, (string) $assignment->node_instance_id, correlationId: $correlationId);
                    $instance->status = 'approved';
                }
                $this->processNodes($instance, $targets, $graph, $actorUserId, correlationId: $correlationId);
            }

            return $this->requireDetail((string) $instance->id);
        });
    }

    /** @return array<string, mixed> */
    public function cancel(string $instanceId, int $actorUserId, string $idempotencyKey, ?string $correlationId = null): array
    {
        return $this->transactions->run(function () use ($instanceId, $actorUserId, $idempotencyKey, $correlationId): array {
            $instance = $this->requireLockedInstance($instanceId);
            if ($this->repository->eventExists($instanceId, $idempotencyKey)) {
                return $this->requireDetail($instanceId);
            }
            if (in_array($instance->status, ['completed', 'cancelled'], true)) {
                throw new WorkflowException('Completed workflow cannot be cancelled.', 'INVALID_WORKFLOW_STATE', 409);
            }
            $this->repository->cancelActiveNodes($instanceId);
            $this->repository->updateInstance($instanceId, ['status' => 'cancelled', 'updated_at' => now()]);
            $this->repository->recordEvent($instanceId, 'instance.cancelled', $actorUserId, null, [], $idempotencyKey, $correlationId);

            return $this->requireDetail($instanceId);
        });
    }

    /** @return array<string, mixed> */
    public function retryBlocked(string $instanceId, int $actorUserId, string $idempotencyKey, ?string $correlationId = null): array
    {
        return $this->transactions->run(function () use ($instanceId, $actorUserId, $idempotencyKey, $correlationId): array {
            $instance = $this->requireLockedInstance($instanceId);
            if ($this->repository->eventExists($instanceId, $idempotencyKey)) {
                return $this->requireDetail($instanceId);
            }
            if ($instance->status !== 'blocked') {
                throw new WorkflowException('Only blocked workflow can be retried.', 'INVALID_WORKFLOW_STATE', 409);
            }
            $blocked = collect($this->repository->activeNodeInstances($instanceId))->firstWhere('status', 'blocked');
            if (! is_object($blocked)) {
                throw new WorkflowException('Blocked node was not found.', 'BLOCKED_NODE_NOT_FOUND', 409);
            }
            $isAction = (string) $blocked->node_id !== ''
                && $this->nodeType((int) $instance->template_version_id, (string) $blocked->node_id) === 'action';
            $resumeStatus = $isAction ? 'approved' : 'running';
            $this->repository->updateInstance($instanceId, ['status' => $resumeStatus, 'updated_at' => now()]);
            $this->repository->recordEvent($instanceId, 'node.retried', $actorUserId, (string) $blocked->id, [], $idempotencyKey, $correlationId);
            $instance->status = $resumeStatus;
            $graph = $this->repository->graph((int) $instance->template_version_id);
            if ($isAction) {
                $this->retryActionNode($instance, $blocked, $graph, $actorUserId, $correlationId);

                return $this->requireDetail($instanceId);
            }
            $this->repository->updateNodeInstance((string) $blocked->id, ['status' => 'cancelled', 'resolved_at' => now(), 'updated_at' => now()]);
            $this->processNodes($instance, [(string) $blocked->node_id], $graph, $actorUserId, true, $correlationId);

            return $this->requireDetail($instanceId);
        });
    }

    /** @param array<string, mixed> $graph */
    private function retryActionNode(object $instance, object $blocked, array $graph, int $actorUserId, ?string $correlationId): void
    {
        $node = collect($graph['nodes'] ?? [])->firstWhere('id', (string) $blocked->node_id);
        if (! is_array($node) || ($node['node_type'] ?? null) !== 'action') {
            throw new WorkflowException('Blocked action definition was not found.', 'INVALID_WORKFLOW_TEMPLATE');
        }
        $nodeInstanceId = (string) $blocked->id;
        $this->repository->updateNodeInstance($nodeInstanceId, [
            'status' => 'active', 'resolved_at' => null, 'updated_at' => now(),
        ]);
        $config = $this->actionExecutor->validateConfiguration(is_array($node['config'] ?? null) ? $node['config'] : []);
        if ($config['execution'] === 'async') {
            $this->repository->recordEvent((string) $instance->id, 'action.dispatched', $actorUserId, $nodeInstanceId, [
                'action_code' => $config['action_code'], 'queue' => $config['queue'], 'retry' => $config['retry'], 'recovery' => true,
            ], correlationId: $correlationId);
            ExecuteWorkflowActionJob::dispatch($nodeInstanceId, $correlationId)->onQueue($config['queue'])->afterCommit();

            return;
        }
        if (! $this->executeInlineAction($instance, $node, $nodeInstanceId, $actorUserId, $correlationId)) {
            return;
        }
        $targets = $this->router->route($instance, $node, $nodeInstanceId, 'completed', $this->variables($instance, 'completed'));
        $this->processNodes($instance, $targets, $graph, $actorUserId, correlationId: $correlationId);
    }

    /** @return 'completed'|'retry'|'ignored' */
    public function executeQueuedAction(string $nodeInstanceId, ?string $correlationId, int $jobAttempt): string
    {
        return $this->transactions->run(function () use ($nodeInstanceId, $correlationId, $jobAttempt): string {
            $reference = $this->repository->nodeInstance($nodeInstanceId);
            if ($reference === null) {
                return 'ignored';
            }
            $instance = $this->requireLockedInstance((string) $reference->instance_id);
            $run = $this->repository->lockNodeInstance($nodeInstanceId);
            if ($run === null || ! in_array($run->status, ['active', 'failed'], true) || ! in_array($instance->status, ['approved', 'running'], true)) {
                return 'ignored';
            }
            $graph = $this->repository->graph((int) $instance->template_version_id);
            $node = collect($graph['nodes'] ?? [])->firstWhere('id', (string) $run->node_id);
            if (! is_array($node) || $node['node_type'] !== 'action') {
                return 'ignored';
            }
            $config = $this->actionExecutor->validateConfiguration(is_array($node['config'] ?? null) ? $node['config'] : []);
            $this->repository->updateNodeInstance($nodeInstanceId, [
                'status' => 'active',
                'result' => $this->encodeResult(['execution_attempt' => $jobAttempt]),
                'updated_at' => now(),
            ]);
            try {
                $result = DB::transaction(fn () => $this->actionExecutor->execute(
                    $instance, $node, $nodeInstanceId, (int) $run->attempt, null, $correlationId,
                    $this->context($instance),
                ));
            } catch (Throwable $exception) {
                $retry = (int) $config['retry'];
                $payload = ['action_code' => $config['action_code'], 'attempt' => $jobAttempt, 'error_type' => class_basename($exception)];
                $this->repository->recordEvent((string) $instance->id, 'action.failed', null, $nodeInstanceId, $payload, correlationId: $correlationId);
                if ($jobAttempt <= $retry) {
                    $this->repository->updateNodeInstance($nodeInstanceId, [
                        'status' => 'failed', 'result' => $this->encodeResult($payload), 'updated_at' => now(),
                    ]);

                    return 'retry';
                }
                $this->blockAction($instance, $nodeInstanceId, $payload, $correlationId);

                return 'ignored';
            }

            $this->completeAction($instance, $node, $nodeInstanceId, $result->output, $correlationId);
            $targets = $this->router->route($instance, $node, $nodeInstanceId, 'completed', $this->variables($instance, 'completed'));
            $this->processNodes($instance, $targets, $graph, null, correlationId: $correlationId);

            return 'completed';
        });
    }

    /** @param list<string> $nodeIds @param array<string, mixed> $graph */
    private function processNodes(object $instance, array $nodeIds, array $graph, ?int $actorUserId, bool $force = false, ?string $correlationId = null): void
    {
        $nodes = collect($graph['nodes'] ?? [])->keyBy('id');
        $queue = $nodeIds;
        $guard = 0;
        while ($queue !== []) {
            if (++$guard > 500) {
                throw new WorkflowException('Workflow automatic routing exceeded safety limit.', 'WORKFLOW_ROUTING_LIMIT');
            }
            $nodeId = array_shift($queue);
            $node = $nodes->get($nodeId);
            if (! is_array($node)) {
                throw new WorkflowException('Target workflow node does not exist.', 'INVALID_WORKFLOW_TEMPLATE');
            }
            $activation = $force
                ? $this->activateIgnoringArrival($instance, $node, $actorUserId, $correlationId)
                : $this->activator->activate($instance, $node, $actorUserId, correlationId: $correlationId);
            $force = false;
            if (! $activation['activated']) {
                continue;
            }
            if ($node['node_type'] === 'end') {
                $this->completeEndNode($instance, $node, $activation['node_instance_id'], $actorUserId, $correlationId);

                continue;
            }
            if ($node['node_type'] === 'action') {
                $config = $this->actionExecutor->validateConfiguration(is_array($node['config'] ?? null) ? $node['config'] : []);
                if ($config['execution'] === 'async') {
                    $this->repository->recordEvent((string) $instance->id, 'action.dispatched', $actorUserId, $activation['node_instance_id'], [
                        'action_code' => $config['action_code'], 'queue' => $config['queue'], 'retry' => $config['retry'],
                    ], correlationId: $correlationId);
                    ExecuteWorkflowActionJob::dispatch($activation['node_instance_id'], $correlationId)
                        ->onQueue($config['queue'])->afterCommit();

                    continue;
                }
                if (! $this->executeInlineAction($instance, $node, $activation['node_instance_id'], $actorUserId, $correlationId)) {
                    continue;
                }
                $targets = $this->router->route($instance, $node, $activation['node_instance_id'], 'completed', $this->variables($instance, 'completed'));
                array_push($queue, ...$targets);

                continue;
            }
            if ($activation['auto_outcome'] !== null) {
                $targets = $this->router->route($instance, $node, $activation['node_instance_id'], $activation['auto_outcome'], $this->variables($instance, $activation['auto_outcome']));
                array_push($queue, ...$targets);
            }
        }
    }

    /** @param array<string, mixed> $node @return array{node_instance_id:string,status:string,auto_outcome:string|null,activated:bool} */
    private function activateIgnoringArrival(object $instance, array $node, ?int $actorUserId, ?string $correlationId): array
    {
        return $this->activator->activate($instance, $node, $actorUserId, true, $correlationId);
    }

    /** @param array<string, mixed> $node */
    private function executeInlineAction(object $instance, array $node, string $nodeInstanceId, ?int $actorUserId, ?string $correlationId): bool
    {
        $config = $this->actionExecutor->validateConfiguration(is_array($node['config'] ?? null) ? $node['config'] : []);
        $nodeAttempt = (int) ($this->repository->nodeInstance($nodeInstanceId)?->attempt ?? 1);
        $maxAttempts = ((int) $config['retry']) + 1;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $result = DB::transaction(fn () => $this->actionExecutor->execute(
                    $instance, $node, $nodeInstanceId, $nodeAttempt, $actorUserId, $correlationId, $this->context($instance),
                ));
                $this->completeAction($instance, $node, $nodeInstanceId, $result->output, $correlationId, $actorUserId);

                return true;
            } catch (Throwable $exception) {
                $payload = ['action_code' => $config['action_code'], 'attempt' => $attempt, 'error_type' => class_basename($exception)];
                $this->repository->recordEvent((string) $instance->id, 'action.failed', $actorUserId, $nodeInstanceId, $payload, correlationId: $correlationId);
                if ($attempt === $maxAttempts) {
                    $this->blockAction($instance, $nodeInstanceId, $payload, $correlationId, $actorUserId);

                    return false;
                }
            }
        }

        return false;
    }

    /** @param array<string, mixed> $node @param array<string, mixed> $output */
    private function completeAction(object $instance, array $node, string $nodeInstanceId, array $output, ?string $correlationId, ?int $actorUserId = null): void
    {
        $this->repository->updateNodeInstance($nodeInstanceId, [
            'status' => 'completed', 'result' => $this->encodeResult(['output' => $output]),
            'resolved_at' => now(), 'updated_at' => now(),
        ]);
        $this->repository->recordEvent((string) $instance->id, 'action.completed', $actorUserId, $nodeInstanceId, [
            'action_code' => $node['config']['action_code'],
        ], correlationId: $correlationId);
        $this->repository->recordEvent((string) $instance->id, 'node.completed', $actorUserId, $nodeInstanceId, [
            'node_key' => $node['node_key'],
        ], correlationId: $correlationId);
    }

    /** @param array<string, mixed> $payload */
    private function blockAction(object $instance, string $nodeInstanceId, array $payload, ?string $correlationId, ?int $actorUserId = null): void
    {
        $this->repository->updateNodeInstance($nodeInstanceId, [
            'status' => 'blocked', 'result' => $this->encodeResult($payload), 'resolved_at' => now(), 'updated_at' => now(),
        ]);
        $this->repository->updateInstance((string) $instance->id, ['status' => 'blocked', 'updated_at' => now()]);
        $this->repository->recordEvent((string) $instance->id, 'node.failed', $actorUserId, $nodeInstanceId, $payload, correlationId: $correlationId);
        $this->repository->recordEvent((string) $instance->id, 'instance.blocked', $actorUserId, $nodeInstanceId, [
            'reason' => 'action_failed', 'action_code' => $payload['action_code'] ?? null,
        ], correlationId: $correlationId);
        $instance->status = 'blocked';
    }

    /** @param array<string, mixed> $node */
    private function completeEndNode(object $instance, array $node, string $nodeInstanceId, ?int $actorUserId, ?string $correlationId): void
    {
        $terminal = (string) (($node['config']['terminal_outcome'] ?? null) ?: 'completed');
        if ($terminal === 'rejected') {
            $this->repository->updateNodeInstance($nodeInstanceId, [
                'status' => 'rejected', 'result' => $this->encodeResult(['outcome' => 'rejected']), 'resolved_at' => now(), 'updated_at' => now(),
            ]);
            $this->repository->recordEvent((string) $instance->id, 'node.rejected', $actorUserId, $nodeInstanceId, [
                'node_key' => $node['node_key'],
            ], correlationId: $correlationId);
            $this->repository->updateInstance((string) $instance->id, ['status' => 'rejected', 'updated_at' => now()]);
            $this->repository->recordEvent((string) $instance->id, 'instance.rejected', $actorUserId, $nodeInstanceId, correlationId: $correlationId);
            $instance->status = 'rejected';

            return;
        }
        if ($terminal === 'cancelled') {
            $this->repository->updateNodeInstance($nodeInstanceId, [
                'status' => 'cancelled', 'result' => $this->encodeResult(['outcome' => 'cancelled']), 'resolved_at' => now(), 'updated_at' => now(),
            ]);
            $this->repository->recordEvent((string) $instance->id, 'node.cancelled', $actorUserId, $nodeInstanceId, [
                'node_key' => $node['node_key'],
            ], correlationId: $correlationId);
            $this->repository->updateInstance((string) $instance->id, ['status' => 'cancelled', 'updated_at' => now()]);
            $this->repository->recordEvent((string) $instance->id, 'instance.cancelled', $actorUserId, $nodeInstanceId, correlationId: $correlationId);
            $instance->status = 'cancelled';

            return;
        }
        $adapter = $this->adapters->get((string) $instance->subject_type);
        $hook = $this->hookContext($instance, $actorUserId);
        $adapter->onApproved($hook);
        $adapter->onCompleted($hook);
        $this->repository->recordEvent((string) $instance->id, 'node.completed', $actorUserId, $nodeInstanceId, [
            'node_key' => $node['node_key'],
        ], correlationId: $correlationId);
        $this->repository->updateInstance((string) $instance->id, ['status' => 'completed', 'completed_at' => now(), 'updated_at' => now()]);
        $this->repository->recordEvent((string) $instance->id, 'instance.completed', $actorUserId, $nodeInstanceId, correlationId: $correlationId);
        $instance->status = 'completed';
    }

    /** @param list<string> $targets @param array<string, mixed> $graph */
    private function targetsBeginPostApprovalPhase(array $targets, array $graph): bool
    {
        $nodes = collect($graph['nodes'] ?? [])->keyBy('id');

        return $targets !== [] && collect($targets)->every(
            static fn (string $id): bool => in_array((string) ($nodes->get($id)['node_type'] ?? ''), ['action', 'end'], true)
        );
    }

    /** @param list<string> $targets @param array<string, mixed> $graph */
    private function targetsEndWithOutcome(array $targets, array $graph, string $outcome): bool
    {
        $nodes = collect($graph['nodes'] ?? [])->keyBy('id');

        return $targets !== [] && collect($targets)->every(function (string $id) use ($nodes, $outcome): bool {
            $target = $nodes->get($id);

            return is_array($target)
                && ($target['node_type'] ?? null) === 'end'
                && (($target['config']['terminal_outcome'] ?? 'completed') === $outcome);
        });
    }

    private function nodeType(int $versionId, string $nodeId): ?string
    {
        $node = collect($this->repository->graph($versionId)['nodes'] ?? [])->firstWhere('id', $nodeId);

        return is_array($node) ? (string) $node['node_type'] : null;
    }

    /** @param array<string, mixed> $value */
    private function encodeResult(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function requireLockedInstance(string $instanceId): object
    {
        $instance = $this->repository->lockInstance($instanceId);
        if ($instance === null) {
            throw new WorkflowException('Workflow instance not found.', 'WORKFLOW_INSTANCE_NOT_FOUND', 404);
        }

        return $instance;
    }

    /** @return array<string, mixed> */
    private function requireDetail(string $instanceId): array
    {
        return $this->repository->instanceDetail($instanceId)
            ?? throw new WorkflowException('Workflow instance not found.', 'WORKFLOW_INSTANCE_NOT_FOUND', 404);
    }

    private function hookContext(object $instance, ?int $actorUserId): WorkflowHookContext
    {
        $subject = new SubjectReference((string) $instance->subject_type, (string) $instance->subject_id);
        $adapter = $this->adapters->get($subject->type);

        return new WorkflowHookContext(
            (string) $instance->id, $subject, (int) $instance->requester_user_id, $actorUserId,
            $this->context($instance), $adapter->lock($subject),
        );
    }

    /** @return array<string, mixed> */
    private function variables(object $instance, string $outcome): array
    {
        return ['instance' => ['id' => $instance->id, 'status' => $instance->status], 'requester_user_id' => (int) $instance->requester_user_id,
            'subject' => ['type' => $instance->subject_type, 'id' => $instance->subject_id], 'context' => $this->context($instance), 'outcome' => $outcome];
    }

    /** @return array<string, mixed> */
    private function context(object $instance): array
    {
        return is_array($instance->context) ? $instance->context : (json_decode((string) ($instance->context ?? '{}'), true, flags: JSON_THROW_ON_ERROR) ?: []);
    }
}
