<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class IndexPermissionData
{
    /**
     * @param array<string, mixed> $filters
     */
    public function __construct(
        public ?string $search = null,
        public array $filters = [],
        public ?string $sortBy = null,
        public string $sortDirection = 'asc',
        public int $page = 1,
        public int $perPage = 15,
    ) {}
}
