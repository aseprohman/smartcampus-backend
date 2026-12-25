<?php

namespace App\Modules\Akademik\Application\Queries\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Support\Kurikulum\VwKurikulumSummarySemesterSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\VwKurikulumSummarySemesterSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwKurikulumSummarySemester;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

final readonly class GetVwKurikulumSummarySemesterReadModelQuery
{
    private const DEFAULT_SORT = ['id_kurikulum' => 'asc'];

    private const FILTERABLE_FIELDS = [
        'id_kurikulum',
        'kurikulum',
        'id_prodi',
        'prodi',
        'semester',
        'jumlah_matkul',
        'total_sks',
        'total_sks_teori',
        'total_sks_praktikum',
        'total_sks_praktikum_lapangan',
        'total_sks_simulasi',
    ];

    private const SEARCHABLE_FIELDS = [
        'kurikulum',
        'prodi',
    ];

    public function __construct(
        private EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    /**
     * @param array<string, mixed> $criteria
     */
    public function execute(array $criteria = []): LengthAwarePaginator
    {
        $query = VwKurikulumSummarySemester::query();

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_FIELDS,
            textSearchColumns: self::SEARCHABLE_FIELDS,
            searchableMap: VwKurikulumSummarySemesterSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: $this->resolveSortCriteria($criteria),
            sortableMap: VwKurikulumSummarySemesterSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate(
            perPage: $this->normalizePerPage((int) ($criteria['per_page'] ?? 15)),
            columns: ['*'],
            pageName: 'page',
            page: $this->normalizePage((int) ($criteria['page'] ?? 1)),
        );
    }

    /**
     * @param array<string, mixed> $criteria
     * @return array<string, string>|string|null
     */
    private function resolveSortCriteria(array $criteria): array|string|null
    {
        $sort = Arr::get($criteria, 'sort');

        if (is_array($sort) || is_string($sort)) {
            return $sort;
        }

        $sortBy = is_string($criteria['sort_by'] ?? null) ? trim((string) $criteria['sort_by']) : null;

        if ($sortBy === null || $sortBy === '' || ! in_array($sortBy, VwKurikulumSummarySemesterSortCatalog::sortableKeys(), true)) {
            return null;
        }

        $direction = strtolower(trim((string) ($criteria['sort_direction'] ?? $criteria['sort_order'] ?? 'asc')));

        return [$sortBy => $direction === 'desc' ? 'desc' : 'asc'];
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