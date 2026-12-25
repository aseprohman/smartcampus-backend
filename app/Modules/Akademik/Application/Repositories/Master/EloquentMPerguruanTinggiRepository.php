<?php

namespace App\Modules\Akademik\Application\Repositories\Master;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Master\MPerguruanTinggiRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Master\MPerguruanTinggiSearchCatalog;
use App\Modules\Akademik\Domain\Support\Master\MPerguruanTinggiSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MPerguruanTinggi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMPerguruanTinggiRepository implements MPerguruanTinggiRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'kode',
        'nama_pt',
        'nama_singkat',
        'id_feeder',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'kode',
        'nama_pt',
        'nama_singkat',
        'id_feeder',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MPerguruanTinggi::query();

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MPerguruanTinggiSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MPerguruanTinggiSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}