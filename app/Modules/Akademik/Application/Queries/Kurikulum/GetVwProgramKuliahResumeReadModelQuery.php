<?php

namespace App\Modules\Akademik\Application\Queries\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Support\Kurikulum\VwProgramKuliahResumeSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\VwProgramKuliahResumeSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwProgramKuliahResume;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

final readonly class GetVwProgramKuliahResumeReadModelQuery
{
    private const DEFAULT_SORT = ['id' => 'asc'];

    private const FILTERABLE_FIELDS = [
        'id',
        'nama_prodi',
        'angkatan',
        'kelas_program',
        'kurikulum',
        'is_active',
        'jumlah_mahasiswa',
        'jumlah_rombel',
        'matkul_no_pengampu',
        'created_at',
        'updated_at',
    ];

    private const SEARCHABLE_FIELDS = [
        'nama_prodi',
        'kelas_program',
        'kurikulum',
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
        $query = VwProgramKuliahResume::query();

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_FIELDS,
            textSearchColumns: self::SEARCHABLE_FIELDS,
            searchableMap: VwProgramKuliahResumeSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: $this->resolveSortCriteria($criteria),
            sortableMap: VwProgramKuliahResumeSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        $query->where('jumlah_mahasiswa', '>', 0);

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

        if ($sortBy === null || $sortBy === '' || ! in_array($sortBy, VwProgramKuliahResumeSortCatalog::sortableKeys(), true)) {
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
