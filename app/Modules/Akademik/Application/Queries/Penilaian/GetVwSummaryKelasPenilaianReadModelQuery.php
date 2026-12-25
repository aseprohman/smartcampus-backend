<?php

namespace App\Modules\Akademik\Application\Queries\Penilaian;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Support\Penilaian\VwSummaryKelasPenilaianSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\VwSummaryKelasPenilaianSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwSummaryKelasPenilaian;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

final readonly class GetVwSummaryKelasPenilaianReadModelQuery
{
    private const DEFAULT_SORT = ['id_jadwal_kelas_matkul' => 'asc'];

    private const FILTERABLE_FIELDS = [
        'id_jadwal_kelas_matkul',
        'id_program_kuliah',
        'id_prodi',
        'kode_prodi',
        'prodi',
        'id_prodi_kelas',
        'prodi_kelas',
        'id_tahun_akademik',
        'tahun_akademik',
        'semester',
        'id_matkul',
        'kode_matkul',
        'nama_matkul',
        'kelas',
        'sks',
        'id_hari',
        'hari',
        'jam_start',
        'jam_end',
        'id_ruangan',
        'kode_ruangan',
        'nama_ruangan',
        'jumlah_mahasiswa',
        'jumlah_sudah_dinilai',
        'jumlah_belum_dinilai',
        'persentase_sudah_dinilai',
        'semua_sudah_dinilai',
    ];

    private const SEARCHABLE_FIELDS = [
        'kode_prodi',
        'prodi',
        'prodi_kelas',
        'tahun_akademik',
        'kode_matkul',
        'nama_matkul',
        'kelas',
        'hari',
        'kode_ruangan',
        'nama_ruangan',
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
        $query = VwSummaryKelasPenilaian::query();

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_FIELDS,
            textSearchColumns: self::SEARCHABLE_FIELDS,
            searchableMap: VwSummaryKelasPenilaianSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: $this->resolveSortCriteria($criteria),
            sortableMap: VwSummaryKelasPenilaianSortCatalog::sortableMap(),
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

        if ($sortBy === null || $sortBy === '' || ! in_array($sortBy, VwSummaryKelasPenilaianSortCatalog::sortableKeys(), true)) {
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