<?php

namespace App\Modules\Akademik\Domain\Contracts\Aktivitas;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MahasiswaAktivitasLogbookDokumentasiRepositoryInterface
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