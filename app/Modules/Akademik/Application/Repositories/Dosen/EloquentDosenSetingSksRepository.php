<?php

namespace App\Modules\Akademik\Application\Repositories\Dosen;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Dosen\DosenSetingSksRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Dosen\DosenSetingSkSearchCatalog;
use App\Modules\Akademik\Domain\Support\Dosen\DosenSetingSkSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenSetingSks;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentDosenSetingSksRepository implements DosenSetingSksRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_dosen',
        'sks',
        'id_tahun_akademik',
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
        $query = DosenSetingSks::with([
    'dosen',
    'tahunAkademik',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: DosenSetingSkSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: DosenSetingSkSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}