<?php

// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Application\Queries\Perwalian;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Support\Perwalian\VwDosenWaliInformasiSearchCatalog;
use App\Modules\Akademik\Domain\Support\Perwalian\VwDosenWaliInformasiSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\VwDosenWaliInformasi;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

final readonly class GetVwDosenWaliInformasiReadModelQuery
{
    private const DEFAULT_SORT = [
        'jumlah_perwalian' => 'desc',
        'nama_dosen' => 'asc',
    ];

    private const FILTERABLE_FIELDS = [
        'id',
        'id_dosen',
        'nip',
        'nidn',
        'gelar_depan',
        'gelar_belakang',
        'nama_dosen',
        'nama_panggilan',
        'tempat_lahir',
        'tgl_lahir',
        'gender',
        'email',
        'whatsapp',
        'alamat',
        'id_photo',
        'status_dosen',
        'unit_kerja',
        'jabatan_fungsional',
        'jumlah_perwalian',
        'jumlah_program_studi',
        'program_studi',
    ];

    private const SEARCHABLE_FIELDS = [
        'nip',
        'nidn',
        'gelar_depan',
        'gelar_belakang',
        'nama_dosen',
        'nama_panggilan',
        'tempat_lahir',
        'gender',
        'email',
        'whatsapp',
        'alamat',
        'status_dosen',
        'unit_kerja',
        'jabatan_fungsional',
    ];

    public function __construct(
        private EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    /**
     * @param  array<string, mixed>  $criteria
     */
    public function execute(array $criteria = []): LengthAwarePaginator
    {
        $query = VwDosenWaliInformasi::query()->with('photo');

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_FIELDS,
            textSearchColumns: self::SEARCHABLE_FIELDS,
            searchableMap: VwDosenWaliInformasiSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: $this->resolveSortCriteria($criteria),
            sortableMap: VwDosenWaliInformasiSortCatalog::sortableMap(),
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
     * @param  array<string, mixed>  $criteria
     * @return array<string, string>|string|null
     */
    private function resolveSortCriteria(array $criteria): array|string|null
    {
        $sort = Arr::get($criteria, 'sort');

        if (is_array($sort) || is_string($sort)) {
            return $sort;
        }

        $sortBy = is_string($criteria['sort_by'] ?? null) ? trim((string) $criteria['sort_by']) : null;

        if ($sortBy === null || $sortBy === '' || ! in_array($sortBy, VwDosenWaliInformasiSortCatalog::sortableKeys(), true)) {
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
