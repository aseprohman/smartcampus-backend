<?php

namespace App\Core\Workflow\Domain\ValueObjects;

final readonly class WorkflowActionResult
{
    /** @param array<string, mixed> $output */
    public function __construct(public array $output = []) {}
}
