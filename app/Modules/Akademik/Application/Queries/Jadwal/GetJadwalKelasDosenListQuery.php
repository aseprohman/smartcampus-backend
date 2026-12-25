<?php

namespace App\Modules\Akademik\Application\Queries\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\IndexJadwalKelasDosenData;
use App\Modules\Akademik\Domain\Contracts\Jadwal\JadwalKelasDosenRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasDosenSearchCatalog;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasDosenSortCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetJadwalKelasDosenListQuery
{
    private const FILTERABLE_FIELDS = [
        'id_jadwal_kelas_matkul',
        'id_dosen',
        'is_primary',
        'is_upload',
        'id_aktivitas_mengajar',
    ];

    public function __construct(
        private JadwalKelasDosenRepositoryInterface $repository,
    ) {}

    /**
     * @param array<string, mixed> $scopedFilters
     */
    public function execute(IndexJadwalKelasDosenData $criteria, array $scopedFilters = []): LengthAwarePaginator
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
        $searchableKeys = JadwalKelasDosenSearchCatalog::searchableKeys();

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

        if ($sortBy === '' || $sortBy === null || ! in_array($sortBy, JadwalKelasDosenSortCatalog::sortableKeys(), true)) {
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