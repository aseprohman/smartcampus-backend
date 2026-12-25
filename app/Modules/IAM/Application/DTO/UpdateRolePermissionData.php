<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class UpdateRolePermissionData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public array $attributes = [],
    ) {}
}
