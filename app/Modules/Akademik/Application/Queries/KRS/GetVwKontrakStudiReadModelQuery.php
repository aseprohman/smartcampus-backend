<?php

namespace App\Modules\Akademik\Application\Queries\KRS;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Support\KRS\VwKontrakStudiSearchCatalog;
use App\Modules\Akademik\Domain\Support\KRS\VwKontrakStudiSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwKontrakStudi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

final readonly class GetVwKontrakStudiReadModelQuery
{
    /**
     * Keep KRS eligibility in sync with the Flag Kartu report. A financial
     * flag locks KRS unless an active manual KRS unlock exists for the same
     * student and academic year.
     */
    private const KRS_ELIGIBILITY_SQL = <<<'SQL'
        CASE
            WHEN COALESCE((
                SELECT MAX(flag.false_krs)
                FROM vw_resume_flag_kartu AS flag
                WHERE flag.nim = vw_kontrak_studi.nim
            ), 0) > 0
            AND NOT EXISTS (
                SELECT 1
                FROM unlocker_flag AS unlock_krs
                WHERE unlock_krs.id_mahasiswa = vw_kontrak_studi.id_mahasiswa
                  AND unlock_krs.id_tahun_akademik = (SELECT semester.id FROM vw_smt_aktif AS semester LIMIT 1)
                  AND unlock_krs.event_type = 'KRS'
                  AND unlock_krs.deleted_at IS NULL
            )
            THEN FALSE
            ELSE TRUE
        END
        SQL;

    private const DEFAULT_SORT = ['id_mahasiswa' => 'asc'];

    private const FILTERABLE_FIELDS = [
        'id_mahasiswa',
        'id_prodi',
        'prodi',
        'id_prodi_kelas',
        'prodi_kelas',
        'id_periode_masuk',
        'angkatan',
        'nama',
        'nim',
        'id_krs_mahasiswa',
        'id_tahun_akademik',
        'status',
        'boleh_krs',
        'id_status_mahasiswa',
        'status_mahasiswa',
        'is_approve',
        'is_mbkm',
        'tgl_approve',
    ];

    private const SEARCHABLE_FIELDS = [
        'prodi',
        'prodi_kelas',
        'angkatan',
        'nama',
        'nim',
        'status_mahasiswa',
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
        $query = VwKontrakStudi::query()
            ->select('vw_kontrak_studi.*')
            ->selectRaw(self::KRS_ELIGIBILITY_SQL.' AS eligibility_krs');

        $filters = (array) Arr::get($criteria, 'filters', []);
        $eligibilityFilter = $filters['boleh_krs'] ?? null;
        unset($filters['boleh_krs']);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: $filters,
            filterableColumns: self::FILTERABLE_FIELDS,
            textSearchColumns: self::SEARCHABLE_FIELDS,
            searchableMap: VwKontrakStudiSearchCatalog::searchableMap(),
        );

        $this->applyEligibilityFilter($query, $eligibilityFilter);
        $this->applySort($query, $criteria);

        return $query->paginate(
            perPage: $this->normalizePerPage((int) ($criteria['per_page'] ?? 15)),
            columns: ['*'],
            pageName: 'page',
            page: $this->normalizePage((int) ($criteria['page'] ?? 1)),
        );
    }

    private function applyEligibilityFilter(Builder $query, mixed $filter): void
    {
        if (is_array($filter)) {
            $filter = $filter['search'] ?? null;
        }

        if ($filter === null || $filter === '') {
            return;
        }

        $eligible = filter_var($filter, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
        if ($eligible !== null) {
            $query->whereRaw('('.self::KRS_ELIGIBILITY_SQL.') IS '.($eligible ? 'TRUE' : 'FALSE'));
        }
    }

    /**
     * @param array<string, mixed> $criteria
     */
    private function applySort(Builder $query, array $criteria): void
    {
        $sort = $this->resolveSortCriteria($criteria);
        $sortArray = is_array($sort) ? $sort : [];
        $eligibilityDirection = $sortArray['boleh_krs'] ?? null;

        if ($eligibilityDirection === null) {
            $this->sortApplier->apply(
                $query,
                sort: $sort,
                sortableMap: VwKontrakStudiSortCatalog::sortableMap(),
                defaultSort: self::DEFAULT_SORT,
            );

            return;
        }

        unset($sortArray['boleh_krs']);
        $this->sortApplier->apply(
            $query,
            sort: $sortArray,
            sortableMap: VwKontrakStudiSortCatalog::sortableMap(),
            defaultSort: [],
        );
        $query->orderByRaw('('.self::KRS_ELIGIBILITY_SQL.') '.($eligibilityDirection === 'desc' ? 'DESC' : 'ASC'))
            ->orderBy('vw_kontrak_studi.id_mahasiswa');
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

        if ($sortBy === null || $sortBy === '' || ! in_array($sortBy, VwKontrakStudiSortCatalog::sortableKeys(), true)) {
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
