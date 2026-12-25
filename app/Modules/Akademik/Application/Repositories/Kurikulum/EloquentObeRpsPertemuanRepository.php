<?php

namespace App\Modules\Akademik\Application\Repositories\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeRpsPertemuanRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeRpsPertemuanSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeRpsPertemuanSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentObeRpsPertemuanRepository implements ObeRpsPertemuanRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_obe_rps',
        'minggu_ke',
        'materi',
        'metode',
        'aktivitas',
        'estimasi_waktu',
        'is_assesment',
        'id_obe_metode_assesment',
        'is_group_based',
        'is_rubric_based',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'materi',
        'metode',
        'aktivitas',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = ObeRpsPertemuan::with([
            'obeMetodeAssesment',
            'obeRps',
            'obeRpsPertemuanCpmk'
        ]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: ObeRpsPertemuanSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: ObeRpsPertemuanSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
