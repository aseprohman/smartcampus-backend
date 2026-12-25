<?php

namespace App\Modules\Akademik\Domain\Contracts\Dosen;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DosenPenugasanRepositoryInterface
{
    /**
     * @param array{
     *     search?: string|null,
     *     filters?: array<string, mixed>,
     *     sort?: array<string, string>|array<int, string>|string|null
     * } $criteria
     */
    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator;
}