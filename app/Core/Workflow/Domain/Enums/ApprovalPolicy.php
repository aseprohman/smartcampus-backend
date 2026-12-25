<?php

namespace App\Core\Workflow\Domain\Enums;

enum ApprovalPolicy: string
{
    case All = 'all';
    case Any = 'any';
    case Quorum = 'quorum';
}
