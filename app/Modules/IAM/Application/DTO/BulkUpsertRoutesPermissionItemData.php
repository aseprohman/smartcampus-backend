<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class BulkUpsertRoutesPermissionItemData
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public ?string $id = null,
        public array $attributes = [],
    ) {}
}