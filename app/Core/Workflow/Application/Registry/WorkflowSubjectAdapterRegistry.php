<?php

namespace App\Core\Workflow\Application\Registry;

use App\Core\Workflow\Domain\Contracts\WorkflowSubjectAdapterInterface;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;

final class WorkflowSubjectAdapterRegistry
{
    /** @var array<string, WorkflowSubjectAdapterInterface> */
    private array $adapters = [];

    public function register(WorkflowSubjectAdapterInterface $adapter): void
    {
        $this->adapters[$adapter->subjectType()] = $adapter;
    }

    public function get(string $subjectType): WorkflowSubjectAdapterInterface
    {
        if (! isset($this->adapters[$subjectType])) {
            throw new WorkflowException("Workflow subject adapter [{$subjectType}] is not registered.", 'SUBJECT_ADAPTER_NOT_FOUND');
        }

        return $this->adapters[$subjectType];
    }

    /** @return list<string> */
    public function catalog(): array
    {
        return array_keys($this->adapters);
    }
}
