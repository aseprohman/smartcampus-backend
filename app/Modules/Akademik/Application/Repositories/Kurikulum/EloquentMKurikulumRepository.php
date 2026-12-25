<?php

namespace App\Modules\Akademik\Application\Repositories\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MKurikulumRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\MKurikulumSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\MKurikulumSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulum;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMKurikulumRepository implements MKurikulumRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_prodi',
        'kurikulum',
        'tahun',
        'studi_ideal',
        'studi_max',
        'info',
        'is_active',
        'sks_wajib',
        'sks_pilihan',
        'sks_lulus',
        'id_feeder',
        'mulai_berlaku',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'kurikulum',
        'id_feeder',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MKurikulum::with('prodi');

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MKurikulumSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MKurikulumSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}