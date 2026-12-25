<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class CreateRoleData
{
    public function __construct(
        public string $code,
        public string $name,
        public ?string $description = null,
        public ?string $status = null,
        public ?bool $isAssignable = null,
        public ?bool $isLock = null,
        public ?array $metadata = null,
    ) {}
}
