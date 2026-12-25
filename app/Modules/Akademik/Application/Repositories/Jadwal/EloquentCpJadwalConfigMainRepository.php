<?php

namespace App\Modules\Akademik\Application\Repositories\Jadwal;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Jadwal\CpJadwalConfigMainRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Jadwal\CpJadwalConfigMainSearchCatalog;
use App\Modules\Akademik\Domain\Support\Jadwal\CpJadwalConfigMainSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigMain;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentCpJadwalConfigMainRepository implements CpJadwalConfigMainRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'key_config',
        'value_char',
        'value_int',
        'value_bool',
        'value_jam',
        'value_date',
        'label',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'key_config',
        'value_char',
        'label',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = CpJadwalConfigMain::query();

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: CpJadwalConfigMainSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: CpJadwalConfigMainSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );
        $query->whereNotNull('label');
        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
