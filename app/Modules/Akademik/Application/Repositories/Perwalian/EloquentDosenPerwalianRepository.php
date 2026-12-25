<?php

namespace App\Modules\Akademik\Application\Repositories\Perwalian;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Perwalian\DosenPerwalianRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Perwalian\DosenPerwalianSearchCatalog;
use App\Modules\Akademik\Domain\Support\Perwalian\DosenPerwalianSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\DosenPerwalian;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentDosenPerwalianRepository implements DosenPerwalianRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_mahasiswa',
        'id_dosen',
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
        $query = DosenPerwalian::with([
    'dosen',
    'tahunAkademik',
    'mahasiswa',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: DosenPerwalianSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: DosenPerwalianSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}