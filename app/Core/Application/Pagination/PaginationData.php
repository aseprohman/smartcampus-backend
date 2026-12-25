<?php

namespace App\Core\Application\Pagination;

use Illuminate\Http\Request;

final readonly class PaginationData
{
    public function __construct(
        public int $page,
        public int $perPage,
        public ?string $sortBy = null,
        public string $sortDirection = 'desc',
    ) {}

    public static function fromRequest(Request $request): self
    {
        $perPage = (int) $request->integer('per_page', config('core.api.default_per_page', 15));
        $maxPerPage = (int) config('core.api.max_per_page', 10000000);

        return new self(
            page: max((int) $request->integer('page', 1), 1),
            perPage: min(max($perPage, 1), $maxPerPage),
            sortBy: $request->query('sort_by'),
            sortDirection: strtolower($request->query('sort_direction', 'desc')) === 'asc' ? 'asc' : 'desc',
        );
    }
}
