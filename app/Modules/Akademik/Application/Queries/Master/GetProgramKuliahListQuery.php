<?php

namespace App\Modules\Akademik\Application\Queries\Master;

use App\Modules\Akademik\Application\DTO\Master\IndexProgramKuliahData;
use App\Modules\Akademik\Domain\Contracts\Master\ProgramKuliahRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Master\ProgramKuliahSearchCatalog;
use App\Modules\Akademik\Domain\Support\Master\ProgramKuliahSortCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetProgramKuliahListQuery
{
    private const FILTERABLE_FIELDS = [
        'id_prodi',
        'id_tahun_akademik',
        'is_active',
        'quotas',
        'info',
        'id_prodi_kelas',
        'id_kurikulum',
        'target_mahasiswa',
        'jml_ikut_seleksi',
        'jml_lulus_seleksi',
        'jml_daftar_ulang',
        'jml_mundur',
        'jml_mgu_pertemuan',
        'tgl_awal',
        'tgl_akhir',
    ];

    public function __construct(
        private ProgramKuliahRepositoryInterface $repository,
    ) {}

    /**
     * @param array<string, mixed> $scopedFilters
     */
    public function execute(IndexProgramKuliahData $criteria, array $scopedFilters = []): LengthAwarePaginator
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
        $searchableKeys = ProgramKuliahSearchCatalog::searchableKeys();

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

        if ($sortBy === '' || $sortBy === null || ! in_array($sortBy, ProgramKuliahSortCatalog::sortableKeys(), true)) {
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