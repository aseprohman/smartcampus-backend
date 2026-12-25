<?php

namespace App\Modules\Akademik\Application\Repositories\Jadwal;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Jadwal\CpJadwalConfigAvailabilityRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Jadwal\CpJadwalConfigAvailabilitySearchCatalog;
use App\Modules\Akademik\Domain\Support\Jadwal\CpJadwalConfigAvailabilitySortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigAvailability;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentCpJadwalConfigAvailabilityRepository implements CpJadwalConfigAvailabilityRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_dosen',
        'id_hari',
        'start_time',
        'end_time',
        'is_available',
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
        $query = CpJadwalConfigAvailability::with([
    'dosen',
    'hari',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: CpJadwalConfigAvailabilitySearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: CpJadwalConfigAvailabilitySortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}