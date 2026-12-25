<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class UpdateRoleData
{
    public function __construct(
        public ?string $code = null,
        public ?string $name = null,
        public ?string $description = null,
        public ?string $status = null,
        public ?bool $isAssignable = null,
        public ?bool $isLock = null,
        public ?bool $isSystem = null,
        public ?array $metadata = null,
    ) {}
}
