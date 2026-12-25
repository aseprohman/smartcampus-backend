<?php

namespace Tests\Unit;

use App\Core\Workflow\Application\Registry\ActorResolverRegistry;
use App\Core\Workflow\Application\Registry\WorkflowActionRegistry;
use App\Core\Workflow\Application\Services\WorkflowTemplateValidator;
use App\Core\Workflow\Domain\Contracts\ActorResolverInterface;
use App\Core\Workflow\Domain\Contracts\WorkflowActionHandlerInterface;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionContext;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionResult;
use App\Core\Workflow\Domain\ValueObjects\WorkflowActionContext;
use App\Core\Workflow\Domain\ValueObjects\WorkflowActionResult;
use Tests\TestCase;

final class WorkflowTemplateValidatorTest extends TestCase
{
    public function test_valid_sequence_and_rejection_loop_are_accepted(): void
    {
        $registry = new ActorResolverRegistry;
        $registry->register(new class implements ActorResolverInterface
        {
            public function code(): string
            {
                return 'test.actor';
            }

            public function validateParameters(array $parameters): void {}

            public function resolve(ActorResolutionContext $context, array $parameters = []): ActorResolutionResult
            {
                return new ActorResolutionResult([]);
            }
        });
        $validator = new WorkflowTemplateValidator($registry);
        $graph = [
            'nodes' => [
                ['id' => 'start', 'node_key' => 'start', 'node_type' => 'start'],
                ['id' => 'approval', 'node_key' => 'approval', 'node_type' => 'approval', 'approval_policy' => 'all', 'approver_rules' => [['selector' => ['resolver' => 'test.actor']]]],
                ['id' => 'end', 'node_key' => 'end', 'node_type' => 'end'],
            ],
            'transitions' => [
                ['from_node_id' => 'start', 'to_node_id' => 'approval', 'outcome' => 'completed'],
                ['from_node_id' => 'approval', 'to_node_id' => 'end', 'outcome' => 'approved'],
                ['from_node_id' => 'approval', 'to_node_id' => 'start', 'outcome' => 'rejected'],
            ],
        ];
        self::assertSame([], $validator->validate($graph));
    }

    public function test_success_cycle_is_rejected(): void
    {
        $validator = new WorkflowTemplateValidator(new ActorResolverRegistry);
        $errors = $validator->validate([
            'nodes' => [['id' => 'start', 'node_key' => 'start', 'node_type' => 'start'], ['id' => 'end', 'node_key' => 'end', 'node_type' => 'end']],
            'transitions' => [
                ['from_node_id' => 'start', 'to_node_id' => 'end', 'outcome' => 'completed'],
                ['from_node_id' => 'end', 'to_node_id' => 'start', 'outcome' => 'completed'],
            ],
        ]);
        self::assertContains('SUCCESS_PATH_CYCLE', array_column($errors, 'code'));
    }

    public function test_action_node_requires_a_registered_action_code(): void
    {
        $actions = new WorkflowActionRegistry;
        $actions->register(new class implements WorkflowActionHandlerInterface
        {
            public function code(): string
            {
                return 'test.generate_billing';
            }

            public function validateConfig(array $config): void {}

            public function execute(WorkflowActionContext $context): WorkflowActionResult
            {
                return new WorkflowActionResult;
            }
        });
        $graph = [
            'nodes' => [
                ['id' => 'start', 'node_key' => 'start', 'node_type' => 'start'],
                ['id' => 'action', 'node_key' => 'billing', 'node_type' => 'action', 'config' => ['action_code' => 'test.generate_billing', 'execution' => 'async', 'queue' => 'high', 'retry' => 3]],
                ['id' => 'end', 'node_key' => 'end', 'node_type' => 'end'],
            ],
            'transitions' => [
                ['from_node_id' => 'start', 'to_node_id' => 'action', 'outcome' => 'submitted'],
                ['from_node_id' => 'action', 'to_node_id' => 'end', 'outcome' => 'completed'],
            ],
        ];

        self::assertSame([], (new WorkflowTemplateValidator(new ActorResolverRegistry, $actions))->validate($graph));

        $graph['nodes'][1]['config']['action_code'] = 'unregistered.action';
        $errors = (new WorkflowTemplateValidator(new ActorResolverRegistry, $actions))->validate($graph);
        self::assertContains('INVALID_WORKFLOW_ACTION', array_column($errors, 'code'));
    }
}
