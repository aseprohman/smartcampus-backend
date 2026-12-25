<?php

namespace App\Modules\IAM\Domain\Contracts;

use Illuminate\Pagination\LengthAwarePaginator;

interface SecurityEventRepositoryInterface
{
    public function search(
        ?string $search = null,
        array $filters = [],
        ?string $sortBy = null,
        string $sortDirection = 'desc',
        int $page = 1,
        int $perPage = 15
    ): LengthAwarePaginator;
}
