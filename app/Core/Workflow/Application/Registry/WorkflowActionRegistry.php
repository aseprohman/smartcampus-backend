<?php

namespace App\Core\Workflow\Application\Registry;

use App\Core\Workflow\Domain\Contracts\WorkflowActionHandlerInterface;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;

final class WorkflowActionRegistry
{
    /** @var array<string, WorkflowActionHandlerInterface> */
    private array $handlers = [];

    public function register(WorkflowActionHandlerInterface $handler): void
    {
        $code = trim($handler->code());
        if ($code === '' || preg_match('/^[a-z][a-z0-9_.-]+$/', $code) !== 1) {
            throw new WorkflowException('Workflow action code is invalid.', 'INVALID_WORKFLOW_ACTION');
        }
        $this->handlers[$code] = $handler;
    }

    public function get(string $code): WorkflowActionHandlerInterface
    {
        if (! isset($this->handlers[$code])) {
            throw new WorkflowException("Workflow action [{$code}] is not registered.", 'WORKFLOW_ACTION_NOT_FOUND');
        }

        return $this->handlers[$code];
    }

    /** @return list<array{code:string}> */
    public function catalog(): array
    {
        return array_values(array_map(
            static fn (WorkflowActionHandlerInterface $handler): array => ['code' => $handler->code()],
            $this->handlers,
        ));
    }
}
