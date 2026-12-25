<?php

namespace App\Core\Workflow\Domain\Contracts;

use App\Core\Workflow\Domain\ValueObjects\SubjectReference;
use App\Core\Workflow\Domain\ValueObjects\WorkflowHookContext;
use App\Core\Workflow\Domain\ValueObjects\WorkflowSubjectSnapshot;

interface WorkflowSubjectAdapterInterface
{
    public function subjectType(): string;

    public function lock(SubjectReference $subject): WorkflowSubjectSnapshot;

    public function onSubmitted(WorkflowHookContext $context): void;

    public function onApproved(WorkflowHookContext $context): void;

    public function onRejected(WorkflowHookContext $context): void;

    public function onCompleted(WorkflowHookContext $context): void;
}
