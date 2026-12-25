<?php

namespace App\Core\Workflow\Domain\ValueObjects;

final readonly class WorkflowSubjectSnapshot
{
    /** @param array<string, mixed> $data */
    public function __construct(public array $data = []) {}
}
