<?php

namespace App\Modules\IAM\Application\DTO;

final readonly class SecurityEventFilterData
{
    public function __construct(
        public ?string $search = null,
        public array $filters = [],
        public ?string $sortBy = null,
        public string $sortDirection = 'desc',
        public int $page = 1,
        public int $perPage = 15,
    ) {}

    public function toArray(): array
    {
        return [
            'search' => $this->search,
            'filters' => $this->filters,
            'sort_by' => $this->sortBy,
            'sort_direction' => $this->sortDirection,
            'page' => $this->page,
            'per_page' => $this->perPage,
        ];
    }
}
