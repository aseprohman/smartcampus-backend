<?php

namespace Tests\Unit;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Workflow\Application\Registry\ActorDataSourceRegistry;
use App\Core\Workflow\Application\Registry\ActorResolverRegistry;
use App\Core\Workflow\Application\Registry\WorkflowActionRegistry;
use App\Core\Workflow\Application\Registry\WorkflowSubjectAdapterRegistry;
use App\Core\Workflow\Application\Services\ActorSelectorEvaluator;
use App\Core\Workflow\Application\Services\ApprovalPolicyEvaluator;
use App\Core\Workflow\Application\Services\SafeActorQueryCompiler;
use App\Core\Workflow\Application\Services\WorkflowActionExecutor;
use App\Core\Workflow\Application\Services\WorkflowConditionEvaluator;
use App\Core\Workflow\Application\Services\WorkflowEngine;
use App\Core\Workflow\Application\Services\WorkflowNodeActivator;
use App\Core\Workflow\Application\Services\WorkflowTransitionRouter;
use App\Core\Workflow\Domain\Contracts\WorkflowActionHandlerInterface;
use App\Core\Workflow\Domain\Contracts\WorkflowRepositoryInterface;
use App\Core\Workflow\Domain\Contracts\WorkflowSubjectAdapterInterface;
use App\Core\Workflow\Domain\ValueObjects\SubjectReference;
use App\Core\Workflow\Domain\ValueObjects\WorkflowActionContext;
use App\Core\Workflow\Domain\ValueObjects\WorkflowActionResult;
use App\Core\Workflow\Domain\ValueObjects\WorkflowHookContext;
use App\Core\Workflow\Domain\ValueObjects\WorkflowSubjectSnapshot;
use Tests\TestCase;

final class WorkflowEngineActionTest extends TestCase
{
    public function test_sync_action_executes_once_before_instance_completes(): void
    {
        $timeline = [];
        $instance = (object) [
            'id' => 'instance-1',
            'template_version_id' => 3,
            'subject_type' => 'test.subject',
            'subject_id' => '42',
            'requester_user_id' => 7,
            'status' => 'draft',
            'lock_version' => 0,
            'context' => json_encode(['_workflow' => ['correlation_id' => 'correlation-1']], JSON_THROW_ON_ERROR),
        ];
        $graph = [
            'nodes' => [
                ['id' => 'start', 'node_key' => 'start', 'name' => 'Start', 'node_type' => 'start'],
                ['id' => 'action', 'node_key' => 'generate', 'name' => 'Generate', 'node_type' => 'action', 'config' => ['action_code' => 'test.generate', 'execution' => 'sync', 'queue' => 'default', 'retry' => 2]],
                ['id' => 'end', 'node_key' => 'end', 'name' => 'End', 'node_type' => 'end', 'config' => ['terminal_outcome' => 'completed']],
            ],
            'transitions' => [],
        ];

        $repository = $this->createMock(WorkflowRepositoryInterface::class);
        $repository->method('lockInstance')->willReturn($instance);
        $repository->method('eventExists')->willReturn(false);
        $repository->method('graph')->willReturn($graph);
        $repository->method('nextAttempt')->willReturn(1);
        $repository->method('incomingCount')->willReturn(0);
        $repository->method('arrivalCount')->willReturn(0);
        $repository->method('createNodeInstance')->willReturnCallback(static fn (array $attributes): string => (string) $attributes['id']);
        $repository->method('nodeInstance')->willReturn((object) ['attempt' => 1]);
        $repository->method('transitionsFrom')->willReturnCallback(static function (string $nodeId): array {
            return match ($nodeId) {
                'start' => [(object) ['id' => 'transition-start-action', 'to_node_id' => 'action', 'condition' => null]],
                'action' => [(object) ['id' => 'transition-action-end', 'to_node_id' => 'end', 'condition' => null]],
                default => [],
            };
        });
        $repository->method('recordTransition')->willReturn(true);
        $repository->method('instanceDetail')->willReturnCallback(static fn (): array => ['id' => 'instance-1', 'status' => $instance->status]);
        $repository->method('updateInstance')->willReturnCallback(function (string $id, array $attributes) use ($instance, &$timeline): void {
            if (isset($attributes['status'])) {
                $instance->status = $attributes['status'];
                $timeline[] = 'instance.'.$attributes['status'];
            }
        });

        $adapters = new WorkflowSubjectAdapterRegistry;
        $adapters->register(new class($timeline) implements WorkflowSubjectAdapterInterface
        {
            public function __construct(private array &$timeline) {}

            public function subjectType(): string
            {
                return 'test.subject';
            }

            public function lock(SubjectReference $subject): WorkflowSubjectSnapshot
            {
                return new WorkflowSubjectSnapshot;
            }

            public function onSubmitted(WorkflowHookContext $context): void
            {
                $this->timeline[] = 'subject.submitted';
            }

            public function onApproved(WorkflowHookContext $context): void
            {
                $this->timeline[] = 'subject.approved';
            }

            public function onRejected(WorkflowHookContext $context): void {}

            public function onCompleted(WorkflowHookContext $context): void
            {
                $this->timeline[] = 'subject.completed';
            }
        });

        $actions = new WorkflowActionRegistry;
        $actions->register(new class($timeline) implements WorkflowActionHandlerInterface
        {
            public function __construct(private array &$timeline) {}

            public function code(): string
            {
                return 'test.generate';
            }

            public function validateConfig(array $config): void {}

            public function execute(WorkflowActionContext $context): WorkflowActionResult
            {
                $this->timeline[] = 'action.executed';

                return new WorkflowActionResult(['generated' => true]);
            }
        });

        $resolvers = new ActorResolverRegistry;
        $selector = new ActorSelectorEvaluator($resolvers, new SafeActorQueryCompiler(new ActorDataSourceRegistry));
        $engine = new WorkflowEngine(
            new class implements TransactionManagerInterface
            {
                public function run(callable $callback): mixed
                {
                    return $callback();
                }
            },
            $repository,
            $adapters,
            new WorkflowNodeActivator($repository, $selector),
            new WorkflowTransitionRouter($repository, new WorkflowConditionEvaluator),
            new ApprovalPolicyEvaluator,
            new WorkflowActionExecutor($actions),
        );

        $result = $engine->submit('instance-1', 7, 'submit-1', 'correlation-1');

        self::assertSame('completed', $result['status']);
        self::assertSame(1, count(array_keys($timeline, 'action.executed', true)));
        self::assertLessThan(
            array_search('subject.completed', $timeline, true),
            array_search('action.executed', $timeline, true),
        );
    }

    public function test_admin_retry_reuses_blocked_action_attempt_and_idempotency_key(): void
    {
        $capturedKey = null;
        $instance = (object) [
            'id' => 'instance-2',
            'template_version_id' => 4,
            'subject_type' => 'test.subject',
            'subject_id' => '51',
            'requester_user_id' => 7,
            'status' => 'blocked',
            'lock_version' => 1,
            'context' => '{}',
        ];
        $node = [
            'id' => 'action-node',
            'node_key' => 'generate',
            'name' => 'Generate',
            'node_type' => 'action',
            'config' => ['action_code' => 'test.generate', 'execution' => 'sync', 'queue' => 'default', 'retry' => 0],
        ];
        $repository = $this->createMock(WorkflowRepositoryInterface::class);
        $repository->method('lockInstance')->willReturn($instance);
        $repository->method('eventExists')->willReturn(false);
        $repository->method('activeNodeInstances')->willReturn([
            (object) ['id' => 'node-instance-2', 'node_id' => 'action-node', 'status' => 'blocked'],
        ]);
        $repository->method('graph')->willReturn(['nodes' => [$node], 'transitions' => []]);
        $repository->method('nodeInstance')->willReturn((object) ['attempt' => 4]);
        $repository->method('transitionsFrom')->willReturn([]);
        $repository->method('instanceDetail')->willReturnCallback(static fn (): array => ['id' => 'instance-2', 'status' => $instance->status]);
        $repository->method('updateInstance')->willReturnCallback(static function (string $id, array $attributes) use ($instance): void {
            $instance->status = $attributes['status'] ?? $instance->status;
        });
        $repository->expects(self::never())->method('createNodeInstance');

        $actions = new WorkflowActionRegistry;
        $actions->register(new class($capturedKey) implements WorkflowActionHandlerInterface
        {
            public function __construct(private ?string &$capturedKey) {}

            public function code(): string
            {
                return 'test.generate';
            }

            public function validateConfig(array $config): void {}

            public function execute(WorkflowActionContext $context): WorkflowActionResult
            {
                $this->capturedKey = $context->idempotencyKey;

                return new WorkflowActionResult(['generated' => true]);
            }
        });
        $resolvers = new ActorResolverRegistry;
        $selector = new ActorSelectorEvaluator($resolvers, new SafeActorQueryCompiler(new ActorDataSourceRegistry));
        $engine = new WorkflowEngine(
            new class implements TransactionManagerInterface
            {
                public function run(callable $callback): mixed
                {
                    return $callback();
                }
            },
            $repository,
            new WorkflowSubjectAdapterRegistry,
            new WorkflowNodeActivator($repository, $selector),
            new WorkflowTransitionRouter($repository, new WorkflowConditionEvaluator),
            new ApprovalPolicyEvaluator,
            new WorkflowActionExecutor($actions),
        );

        $result = $engine->retryBlocked('instance-2', 99, 'retry-command-1', 'correlation-2');

        self::assertSame('approved', $result['status']);
        self::assertSame('instance-2:action-node:4', $capturedKey);
    }
}
