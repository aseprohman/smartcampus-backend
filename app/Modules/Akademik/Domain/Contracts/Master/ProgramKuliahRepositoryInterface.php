<?php

namespace App\Modules\Akademik\Domain\Contracts\Master;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProgramKuliahRepositoryInterface
{
    public function findIdByAcademicPlacement(
        int $prodiId,
        int $prodiKelasId,
        int $tahunAkademikId,
    ): ?int;

    /**
     * @param array{
     *     search?: string|null,
     *     filters?: array<string, mixed>,
     *     sort?: array<string, string>|array<int, string>|string|null
     * } $criteria
     */
    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator;
}
