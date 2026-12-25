<?php

namespace Tests\Unit;

use App\Core\Workflow\Application\Services\ApprovalPolicyEvaluator;
use App\Core\Workflow\Application\Services\WorkflowConditionEvaluator;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;
use PHPUnit\Framework\TestCase;

final class WorkflowConditionEvaluatorTest extends TestCase
{
    public function test_nested_conditions_use_context_paths_and_safe_operators(): void
    {
        $evaluator = new WorkflowConditionEvaluator;
        self::assertTrue($evaluator->evaluate([
            'all' => [
                ['field' => 'context.amount', 'operator' => 'gte', 'value' => 100],
                ['field' => 'subject.type', 'operator' => 'eq', 'value' => 'academic.study_plan'],
                ['any' => [
                    ['field' => 'context.kind', 'operator' => 'eq', 'value' => 'regular'],
                    ['field' => 'context.kind', 'operator' => 'eq', 'value' => 'mbkm'],
                ]],
            ],
        ], ['context' => ['amount' => 150, 'kind' => 'regular'], 'subject' => ['type' => 'academic.study_plan']]));
    }

    public function test_approval_policies_cover_all_any_and_quorum(): void
    {
        $evaluator = new ApprovalPolicyEvaluator;
        $assignments = [(object) ['status' => 'approved'], (object) ['status' => 'approved'], (object) ['status' => 'pending']];
        self::assertFalse($evaluator->approved('all', null, $assignments));
        self::assertTrue($evaluator->approved('any', null, $assignments));
        self::assertTrue($evaluator->approved('quorum', 2, $assignments));
        self::assertFalse($evaluator->irreversiblyRejected('quorum', 3, $assignments));
    }

    public function test_invalid_condition_shape_is_rejected_before_runtime(): void
    {
        $this->expectException(WorkflowException::class);

        (new WorkflowConditionEvaluator)->validate([
            'field' => 'context.kind',
            'operator' => 'in',
            'value' => 'regular',
        ]);
    }
}
