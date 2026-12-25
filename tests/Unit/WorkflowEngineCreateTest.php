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
use App\Core\Workflow\Domain\Contracts\WorkflowRepositoryInterface;
use App\Core\Workflow\Domain\Contracts\WorkflowSubjectAdapterInterface;
use App\Core\Workflow\Domain\ValueObjects\SubjectReference;
use App\Core\Workflow\Domain\ValueObjects\WorkflowHookContext;
use App\Core\Workflow\Domain\ValueObjects\WorkflowSubjectSnapshot;
use Tests\TestCase;

final class WorkflowEngineCreateTest extends TestCase
{
    public function test_create_is_idempotent_and_preserves_correlation_metadata(): void
    {
        $repository = $this->createMock(WorkflowRepositoryInterface::class);
        $repository->expects(self::once())->method('instanceIdByIdempotency')->with('request-1')->willReturn(null);
        $repository->expects(self::once())->method('publishedVersion')->with('academic.document')->willReturn([
            'id' => 8,
            'subject_type' => 'academic.document_request',
        ]);
        $repository->expects(self::once())->method('createInstance')->with(self::callback(function (array $attributes): bool {
            $context = json_decode($attributes['context'], true, flags: JSON_THROW_ON_ERROR);

            return $attributes['status'] === 'draft'
                && $context['_workflow']['correlation_id'] === 'correlation-1'
                && $context['subject_snapshot']['state'] === 'draft';
        }))->willReturn('instance-1');
        $repository->expects(self::once())->method('recordEvent')->with(
            'instance-1',
            'instance.created',
            7,
            null,
            self::callback(static fn (array $payload): bool => $payload['subject_id'] === '42'),
            null,
            'correlation-1',
        );
        $repository->expects(self::once())->method('instanceDetail')->with('instance-1')->willReturn(['id' => 'instance-1', 'status' => 'draft']);

        $adapters = new WorkflowSubjectAdapterRegistry;
        $adapters->register(new class implements WorkflowSubjectAdapterInterface
        {
            public function subjectType(): string
            {
                return 'academic.document_request';
            }

            public function lock(SubjectReference $subject): WorkflowSubjectSnapshot
            {
                return new WorkflowSubjectSnapshot(['state' => 'draft']);
            }

            public function onSubmitted(WorkflowHookContext $context): void {}

            public function onApproved(WorkflowHookContext $context): void {}

            public function onRejected(WorkflowHookContext $context): void {}

            public function onCompleted(WorkflowHookContext $context): void {}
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
            new WorkflowActionExecutor(new WorkflowActionRegistry),
        );

        self::assertSame(
            ['id' => 'instance-1', 'status' => 'draft'],
            $engine->create('academic.document', '42', 7, ['source' => 'unit-test'], 'request-1', 'correlation-1'),
        );
    }
}
