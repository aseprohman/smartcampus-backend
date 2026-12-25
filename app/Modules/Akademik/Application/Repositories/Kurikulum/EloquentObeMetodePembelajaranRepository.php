<?php

namespace App\Modules\Akademik\Application\Repositories\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeMetodePembelajaranRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeMetodePembelajaranSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeMetodePembelajaranSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeMetodePembelajaran;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentObeMetodePembelajaranRepository implements ObeMetodePembelajaranRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'metode',
        'deskripsi',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'metode',
        'deskripsi',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = ObeMetodePembelajaran::query();

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: ObeMetodePembelajaranSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: ObeMetodePembelajaranSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}