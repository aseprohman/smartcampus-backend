<?php

namespace App\Modules\Akademik\Application\Queries\Penilaian;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Support\Penilaian\VwIpkHistorisMahasiswaSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\VwIpkHistorisMahasiswaSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwIpkHistorisMahasiswa;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

final readonly class GetVwIpkHistorisMahasiswaReadModelQuery
{
    private const DEFAULT_SORT = ['id_tahun_akademik' => 'asc'];

    private const FILTERABLE_FIELDS = [
        'id_tahun_akademik',
        'tahun_akademik',
        'id_prodi',
        'kode_prodi',
        'prodi',
        'id_periode_masuk',
        'tahun_angkatan',
        'angkatan',
        'id_mahasiswa',
        'nim',
        'nama',
        'jumlah_matkul_ipk',
        'jumlah_sks_ipk',
        'ipk',
    ];

    private const SEARCHABLE_FIELDS = [
        'tahun_akademik',
        'kode_prodi',
        'prodi',
        'angkatan',
        'nim',
        'nama',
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
        $query = VwIpkHistorisMahasiswa::query();

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_FIELDS,
            textSearchColumns: self::SEARCHABLE_FIELDS,
            searchableMap: VwIpkHistorisMahasiswaSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: $this->resolveSortCriteria($criteria),
            sortableMap: VwIpkHistorisMahasiswaSortCatalog::sortableMap(),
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

        if ($sortBy === null || $sortBy === '' || ! in_array($sortBy, VwIpkHistorisMahasiswaSortCatalog::sortableKeys(), true)) {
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