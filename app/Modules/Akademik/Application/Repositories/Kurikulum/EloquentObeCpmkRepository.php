<?php

namespace App\Modules\Akademik\Application\Repositories\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeCpmkRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeCpmkSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeCpmkSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmk;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentObeCpmkRepository implements ObeCpmkRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_kurikulum_matkul',
        'kode',
        'deskripsi',
        'indikator',
        'bobot_cpl',
        'urutan',
        'is_active',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'kode',
        'deskripsi',
        'indikator',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = ObeCpmk::with('kurikulumMatkul');

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: ObeCpmkSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: ObeCpmkSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
