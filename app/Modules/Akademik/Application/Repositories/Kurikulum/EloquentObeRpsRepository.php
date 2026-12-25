<?php

namespace App\Modules\Akademik\Application\Repositories\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeRpsRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeRpSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeRpSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRps;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentObeRpsRepository implements ObeRpsRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_kurikulum_matkul',
        'id_tahun_akademik',
        'id_dosen_staff_penyusun',
        'kode_dokumen',
        'versi',
        'deskripsi',
        'pustaka',
        'status',
        'id_dosen_staff_approved_by',
        'approved_at',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'kode_dokumen',
        'versi',
        'deskripsi',
        'status',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = ObeRps::with([
    'dosenStaffApprovedBy',
    'dosenStaffPenyusun',
    'kurikulumMatkul',
    'tahunAkademik',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: ObeRpSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: ObeRpSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}