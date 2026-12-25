<?php

namespace App\Modules\Akademik\Application\Repositories\Master;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Master\MTahunAkademikRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Master\MTahunAkademikSearchCatalog;
use App\Modules\Akademik\Domain\Support\Master\MTahunAkademikSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMTahunAkademikRepository implements MTahunAkademikRepositoryInterface
{
    private const DEFAULT_SORT = [
        'tahun_1' => 'desc',
        'jenis' => 'asc',
    ];

    private const FILTERABLE_COLUMNS = [
        'tahun_1',
        'tahun_2',
        'jenis',
        'is_active',
        'id_feeder',
        'start_date',
        'end_date',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'id_feeder',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MTahunAkademik::query();

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MTahunAkademikSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MTahunAkademikSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
