<?php

namespace App\Modules\Akademik\Application\Queries\Mahasiswa;

use App\Modules\Akademik\Application\DTO\Mahasiswa\IndexMahasiswaKelaData;
use App\Modules\Akademik\Domain\Contracts\Mahasiswa\MahasiswaKelasRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetMahasiswaKelasListQuery
{
    private const FILTERABLE_FIELDS = [
        'kelas',
        'jumlah',
        'id_program_kuliah',
    ];

    private const SORTABLE_FIELDS = [
        'id',
        'kelas',
        'jumlah',
        'id_program_kuliah',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function __construct(
        private MahasiswaKelasRepositoryInterface $repository,
    ) {}

    /**
     * @param array<string, mixed> $scopedFilters
     */
    public function execute(IndexMahasiswaKelaData $criteria, array $scopedFilters = []): LengthAwarePaginator
    {
        $filters = $this->normalizeFilters($criteria->filters);

        foreach ($scopedFilters as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $filters[(string) $key] = $value;
        }

        return $this->repository->paginate(
            criteria: [
                'search' => $this->normalizeSearch($criteria->search),
                'filters' => $filters,
                'sort' => $this->normalizeSort($criteria->sortBy, $criteria->sortDirection),
            ],
            perPage: $this->normalizePerPage($criteria->perPage),
            page: $this->normalizePage($criteria->page),
        );
    }

    private function normalizeSearch(?string $search): ?string
    {
        $search = trim((string) $search);

        return $search === '' ? null : $search;
    }

    private function normalizeFilters(array $filters): array
    {
        $normalized = [];

        foreach ($filters as $key => $value) {
            if (! in_array($key, self::FILTERABLE_FIELDS, true) || $value === null || $value === '') {
                continue;
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    private function normalizeSort(?string $sortBy, ?string $sortDirection): array
    {
        $sortBy = is_string($sortBy) ? trim($sortBy) : null;

        if ($sortBy === '' || $sortBy === null || ! in_array($sortBy, self::SORTABLE_FIELDS, true)) {
            return [];
        }

        return [$sortBy => strtolower((string) $sortDirection) === 'asc' ? 'asc' : 'desc'];
    }

    private function normalizePage(int $page): int
    {
        return max($page, 1);
    }

    private function normalizePerPage(int $perPage): int
    {
        $maxPerPage = (int) config('core.api.max_per_page', 100);

        return min(max($perPage, 1), $maxPerPage);
    }
}