<?php

namespace App\Modules\Akademik\Application\Repositories\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeProfilLulusanRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeProfilLulusanSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeProfilLulusanSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeProfilLulusan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentObeProfilLulusanRepository implements ObeProfilLulusanRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_kurikulum',
        'kode',
        'profil_lulusan',
        'deskripsi',
        'is_active',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'kode',
        'profil_lulusan',
        'deskripsi',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = ObeProfilLulusan::with('kurikulum');

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: ObeProfilLulusanSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: ObeProfilLulusanSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}