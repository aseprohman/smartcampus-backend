<?php

namespace App\Modules\Akademik\Application\DTO\Master;

final readonly class IndexMPerguruanTinggiData
{
    /**
     * @param array<string, mixed> $filters
     */
    public function __construct(
        public array $filters = [],
        public ?string $search = null,
        public int $page = 1,
        public int $perPage = 15,
        public ?string $sortBy = null,
        public ?string $sortDirection = null,
    ) {}
}