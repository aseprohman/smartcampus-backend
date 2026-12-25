<?php

namespace App\Modules\Akademik\Application\Queries\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Support\Kurikulum\VwSummaryProfilMatkulSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\VwSummaryProfilMatkulSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwSummaryProfilMatkul;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

final readonly class GetVwSummaryProfilMatkulReadModelQuery
{
    private const DEFAULT_SORT = ['id_profil_lulusan' => 'asc'];

    private const FILTERABLE_FIELDS = [
        'id_profil_lulusan',
        'id_kurikulum',
        'kode_profil_lulusan',
        'profil_lulusan',
        'semester',
        'id_kurikulum_matkul',
        'id_matkul',
        'kode_matkul',
        'nama_matkul',
        'sks',
        'jumlah_cpl',
        'kode_cpl',
    ];

    private const SEARCHABLE_FIELDS = [
        'kode_profil_lulusan',
        'profil_lulusan',
        'kode_matkul',
        'nama_matkul',
        'kode_cpl',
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
        $query = VwSummaryProfilMatkul::query();

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_FIELDS,
            textSearchColumns: self::SEARCHABLE_FIELDS,
            searchableMap: VwSummaryProfilMatkulSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: $this->resolveSortCriteria($criteria),
            sortableMap: VwSummaryProfilMatkulSortCatalog::sortableMap(),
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

        if ($sortBy === null || $sortBy === '' || ! in_array($sortBy, VwSummaryProfilMatkulSortCatalog::sortableKeys(), true)) {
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