<?php

namespace App\Core\Workflow\Domain\Enums;

enum WorkflowInstanceStatus: string
{
    case Draft = 'draft';
    case Running = 'running';
    case Blocked = 'blocked';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
