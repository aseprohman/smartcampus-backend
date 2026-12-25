<?php

namespace App\Core\Workflow\Domain\Enums;

enum WorkflowNodeType: string
{
    case Start = 'start';
    case Approval = 'approval';
    case Gateway = 'gateway';
    case Action = 'action';
    case End = 'end';
}
