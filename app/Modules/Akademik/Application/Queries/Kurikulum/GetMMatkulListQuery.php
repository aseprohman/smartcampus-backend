<?php

namespace App\Modules\Akademik\Application\Queries\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexMMatkulData;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\MMatkulSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\MMatkulSortCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetMMatkulListQuery
{
    private const FILTERABLE_FIELDS = [
        'kode',
        'nama_matkul_ind',
        'singkatan_matkul_ind',
        'nama_matkul_eng',
        'singkatan_matkul_eng',
        'sks_teori',
        'sks_praktikum',
        'sks_praktikum_lapangan',
        'is_active',
        'min_bobot',
        'id_matkul_sifat',
        'id_matkul_kelompok',
        'id_kurikulum_jenis',
        'info',
        'sks_simulasi',
        'min_ipk',
        'jml_pertemuan',
        'semester',
        'ada_sap',
        'ada_silabus',
        'ada_bahan_ajar',
        'ada_acara_praktek',
        'ada_diktat',
        'id_feeder',
        'is_change',
        'id_prodi',
        'is_wajib',
        'is_matkul_praktikum',
    ];

    public function __construct(
        private MMatkulRepositoryInterface $repository,
    ) {}

    /**
     * @param array<string, mixed> $scopedFilters
     */
    public function execute(IndexMMatkulData $criteria, array $scopedFilters = []): LengthAwarePaginator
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
        $searchableKeys = MMatkulSearchCatalog::searchableKeys();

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

        if ($sortBy === '' || $sortBy === null || ! in_array($sortBy, MMatkulSortCatalog::sortableKeys(), true)) {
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