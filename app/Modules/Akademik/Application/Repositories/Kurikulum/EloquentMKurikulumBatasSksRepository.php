<?php

namespace App\Modules\Akademik\Application\Repositories\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MKurikulumBatasSksRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\MKurikulumBatasSkSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\MKurikulumBatasSkSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumBatasSks;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMKurikulumBatasSksRepository implements MKurikulumBatasSksRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_kurikulum',
        'ipk_start',
        'ipk_end',
        'jml_sks',
        'keterangan',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'keterangan',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MKurikulumBatasSks::with('kurikulum');

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MKurikulumBatasSkSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MKurikulumBatasSkSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}