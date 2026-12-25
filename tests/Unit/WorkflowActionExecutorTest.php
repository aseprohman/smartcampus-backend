<?php

namespace Tests\Unit;

use App\Core\Workflow\Application\Registry\WorkflowActionRegistry;
use App\Core\Workflow\Application\Services\WorkflowActionExecutor;
use App\Core\Workflow\Domain\Contracts\WorkflowActionHandlerInterface;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;
use App\Core\Workflow\Domain\ValueObjects\WorkflowActionContext;
use App\Core\Workflow\Domain\ValueObjects\WorkflowActionResult;
use Tests\TestCase;

final class WorkflowActionExecutorTest extends TestCase
{
    public function test_registered_action_receives_a_safe_idempotent_context(): void
    {
        $captured = null;
        $registry = new WorkflowActionRegistry;
        $registry->register(new class($captured) implements WorkflowActionHandlerInterface
        {
            public function __construct(private mixed &$captured) {}

            public function code(): string
            {
                return 'test.generate_document';
            }

            public function validateConfig(array $config): void
            {
                if (($config['document_type'] ?? null) !== 'letter') {
                    throw new WorkflowException('document_type is invalid.', 'INVALID_WORKFLOW_ACTION');
                }
            }

            public function execute(WorkflowActionContext $context): WorkflowActionResult
            {
                $this->captured = $context;

                return new WorkflowActionResult(['document_id' => 99]);
            }
        });

        $result = (new WorkflowActionExecutor($registry))->execute(
            (object) [
                'id' => 'instance-1',
                'subject_type' => 'academic.document_request',
                'subject_id' => '42',
                'requester_user_id' => 7,
            ],
            [
                'id' => 'node-1',
                'node_key' => 'generate_document',
                'config' => [
                    'action_code' => 'test.generate_document',
                    'document_type' => 'letter',
                    'execution' => 'sync',
                    'queue' => 'default',
                    'retry' => 2,
                ],
            ],
            'node-instance-1',
            3,
            11,
            'correlation-1',
            ['source' => 'unit-test'],
        );

        self::assertSame(['document_id' => 99], $result->output);
        self::assertInstanceOf(WorkflowActionContext::class, $captured);
        self::assertSame('instance-1:node-1:3', $captured->idempotencyKey);
        self::assertSame('academic.document_request', $captured->subject->type);
        self::assertSame('42', $captured->subject->id);
        self::assertSame('correlation-1', $captured->correlationId);
    }

    public function test_unknown_action_and_non_allowlisted_queue_are_rejected(): void
    {
        $executor = new WorkflowActionExecutor(new WorkflowActionRegistry);

        try {
            $executor->validateConfiguration(['action_code' => 'missing.action']);
            self::fail('Unknown action must be rejected.');
        } catch (WorkflowException $exception) {
            self::assertSame('WORKFLOW_ACTION_NOT_FOUND', $exception->errorCode);
        }

        $registry = new WorkflowActionRegistry;
        $registry->register(new class implements WorkflowActionHandlerInterface
        {
            public function code(): string
            {
                return 'test.action';
            }

            public function validateConfig(array $config): void {}

            public function execute(WorkflowActionContext $context): WorkflowActionResult
            {
                return new WorkflowActionResult;
            }
        });

        $this->expectException(WorkflowException::class);
        (new WorkflowActionExecutor($registry))->validateConfiguration([
            'action_code' => 'test.action',
            'queue' => 'user-controlled-queue',
        ]);
    }
}
