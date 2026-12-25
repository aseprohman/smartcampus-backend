<?php

namespace App\Modules\Akademik\Domain\Contracts\Penilaian;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MahasiswaKonversiNilaiRepositoryInterface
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