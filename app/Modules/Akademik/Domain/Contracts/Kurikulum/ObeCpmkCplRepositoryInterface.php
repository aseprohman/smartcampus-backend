<?php

namespace App\Modules\Akademik\Domain\Contracts\Kurikulum;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ObeCpmkCplRepositoryInterface
{
    /**
     * @param array{
     *     search?: string|null,
     *     filters?: array{id_kurikulum?: int|string|null}&array<string, mixed>,
     *     sort?: array<string, string>|array<int, string>|string|null
     * } $criteria
     */
    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator;
}
