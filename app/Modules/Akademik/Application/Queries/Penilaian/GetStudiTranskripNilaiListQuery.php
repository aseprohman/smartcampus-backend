<?php

namespace App\Modules\Akademik\Application\Queries\Penilaian;

use App\Modules\Akademik\Application\DTO\Penilaian\IndexStudiTranskripNilaiData;
use App\Modules\Akademik\Domain\Contracts\Penilaian\StudiTranskripNilaiRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripNilaiSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripNilaiSortCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetStudiTranskripNilaiListQuery
{
    private const FILTERABLE_FIELDS = [
        'id_matkul',
        'bobot',
        'grade',
        'is_lulus',
        'semester',
        'id_studi_transkrip',
        'nilai',
        'sks',
        'id_konversi_aktivitas',
        'id_nilai_transfer',
        'id_jadwal_kelas_matkul',
        'id_mahasiswa',
    ];

    public function __construct(
        private StudiTranskripNilaiRepositoryInterface $repository,
    ) {}

    /**
     * @param array<string, mixed> $scopedFilters
     */
    public function execute(IndexStudiTranskripNilaiData $criteria, array $scopedFilters = []): LengthAwarePaginator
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
        $searchableKeys = StudiTranskripNilaiSearchCatalog::searchableKeys();

        foreach ($filters as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $isDirectField = in_array($key, self::FILTERABLE_FIELDS, true);
            $isSearchAlias = in_array($key, $searchableKeys, true);

            if (! $isDirectField && ! $isSearchAlias) {
                continue;
            }

            if ($isSearchAlias && ! $isDirectField && (! is_array($value) || ! array_key_exists('search', $value))) {
                continue;
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    private function normalizeSort(?string $sortBy, ?string $sortDirection): array
    {
        $sortBy = is_string($sortBy) ? trim($sortBy) : null;

        if ($sortBy === '' || $sortBy === null || ! in_array($sortBy, StudiTranskripNilaiSortCatalog::sortableKeys(), true)) {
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