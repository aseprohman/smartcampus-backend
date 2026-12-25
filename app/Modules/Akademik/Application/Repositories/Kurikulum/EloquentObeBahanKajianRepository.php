<?php

namespace App\Modules\Akademik\Application\Repositories\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeBahanKajianRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeBahanKajianSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeBahanKajianSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeBahanKajian;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentObeBahanKajianRepository implements ObeBahanKajianRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_kurikulum',
        'nama_bahan_kajian',
        'deskripsi',
        'kelompok',
        'id_file',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'nama_bahan_kajian',
        'deskripsi',
        'kelompok',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = ObeBahanKajian::with([
    'file',
    'kurikulum',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: ObeBahanKajianSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: ObeBahanKajianSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}