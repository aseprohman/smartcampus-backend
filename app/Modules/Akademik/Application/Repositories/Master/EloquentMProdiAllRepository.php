<?php

namespace App\Modules\Akademik\Application\Repositories\Master;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Master\MProdiAllRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Master\MProdiAllSearchCatalog;
use App\Modules\Akademik\Domain\Support\Master\MProdiAllSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MProdiAll;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMProdiAllRepository implements MProdiAllRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_perguruan_tinggi',
        'kode',
        'prodi',
        'status',
        'id_jenjang_pendidikan',
        'id_feeder',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'kode',
        'prodi',
        'status',
        'id_feeder',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MProdiAll::with([
    'perguruanTinggi',
    'jenjangPendidikan',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MProdiAllSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MProdiAllSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}