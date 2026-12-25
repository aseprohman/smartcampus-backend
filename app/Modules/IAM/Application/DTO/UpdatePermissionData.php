<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class UpdatePermissionData
{
    public function __construct(
        public ?string $name = null,
        public ?string $description = null,
        public ?string $module = null,
        public ?string $category = null,
        public ?string $status = null,
        public ?bool $isAssignable = null,
        public ?array $metadata = null,
    ) {}
}
