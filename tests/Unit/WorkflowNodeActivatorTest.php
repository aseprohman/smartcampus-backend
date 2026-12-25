<?php

namespace Tests\Unit;

use App\Core\Workflow\Application\Registry\ActorDataSourceRegistry;
use App\Core\Workflow\Application\Registry\ActorResolverRegistry;
use App\Core\Workflow\Application\Services\ActorSelectorEvaluator;
use App\Core\Workflow\Application\Services\SafeActorQueryCompiler;
use App\Core\Workflow\Application\Services\WorkflowNodeActivator;
use App\Core\Workflow\Domain\Contracts\ActorResolverInterface;
use App\Core\Workflow\Domain\Contracts\WorkflowRepositoryInterface;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionContext;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionResult;
use RuntimeException;
use Tests\TestCase;

final class WorkflowNodeActivatorTest extends TestCase
{
    public function test_resolver_failure_blocks_the_node_and_instance_with_safe_events(): void
    {
        $repository = $this->createMock(WorkflowRepositoryInterface::class);
        $repository->method('incomingCount')->willReturn(1);
        $repository->method('nextAttempt')->willReturn(1);
        $repository->method('arrivalCount')->willReturn(1);
        $repository->method('createNodeInstance')->willReturn('node-instance-1');
        $statuses = [];
        $events = [];
        $repository->method('updateInstance')->willReturnCallback(function (string $id, array $attributes) use (&$statuses): void {
            $statuses[] = $attributes['status'] ?? null;
        });
        $repository->method('updateNodeInstance')->willReturnCallback(function (string $id, array $attributes) use (&$statuses): void {
            $statuses[] = $attributes['status'] ?? null;
        });
        $repository->method('recordEvent')->willReturnCallback(function (string $instanceId, string $eventType) use (&$events): void {
            $events[] = $eventType;
        });

        $resolvers = new ActorResolverRegistry;
        $resolvers->register(new class implements ActorResolverInterface
        {
            public function code(): string
            {
                return 'test.failing';
            }

            public function validateParameters(array $parameters): void {}

            public function resolve(ActorResolutionContext $context, array $parameters = []): ActorResolutionResult
            {
                throw new RuntimeException('Sensitive resolver detail must not be persisted.');
            }
        });
        $instance = (object) [
            'id' => 'instance-1',
            'subject_type' => 'test.subject',
            'subject_id' => '42',
            'requester_user_id' => 7,
            'context' => '{}',
            'status' => 'running',
        ];
        $activator = new WorkflowNodeActivator(
            $repository,
            new ActorSelectorEvaluator($resolvers, new SafeActorQueryCompiler(new ActorDataSourceRegistry)),
        );

        $result = $activator->activate($instance, [
            'id' => 'approval-1',
            'node_key' => 'advisor',
            'node_type' => 'approval',
            'join_policy' => 'any_incoming',
            'allow_self_approval' => false,
            'approver_rules' => [['selector' => ['resolver' => 'test.failing']]],
        ]);

        self::assertSame('blocked', $result['status']);
        self::assertSame('blocked', $instance->status);
        self::assertContains('resolver.failed', $events);
        self::assertContains('instance.blocked', $events);
        self::assertSame(['blocked', 'blocked'], $statuses);
    }
}
