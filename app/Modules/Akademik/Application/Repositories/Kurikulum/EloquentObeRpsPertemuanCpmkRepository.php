<?php

namespace App\Modules\Akademik\Application\Repositories\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeRpsPertemuanCpmkRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeRpsPertemuanCpmkSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeRpsPertemuanCpmkSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuanCpmk;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentObeRpsPertemuanCpmkRepository implements ObeRpsPertemuanCpmkRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_obe_rps_pertemuan',
        'id_obe_cpmk_cpl',
        'id_obe_sub_cpmk',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        // No text-searchable columns detected from schema.
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = ObeRpsPertemuanCpmk::with([
            'obeCpmkCpl.obeCpmk',
            'obeCpmkCpl.obeCpl',
            'obeRpsPertemuan',
            'obeSubCpmk.obeCpmkCpl.obeCpmk',
            'obeSubCpmk.obeCpmkCpl.obeCpl',
        ]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: ObeRpsPertemuanCpmkSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: ObeRpsPertemuanCpmkSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
