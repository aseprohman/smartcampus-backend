<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class AssignUserRoleData
{
    public function __construct(
        public string $roleId,
    ) {}
}
