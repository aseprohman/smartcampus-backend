<?php

namespace App\Modules\Akademik\Application\Repositories\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeCpmkCplRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeCpmkCplSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeCpmkCplSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmkCpl;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class EloquentObeCpmkCplRepository implements ObeCpmkCplRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_obe_cpmk',
        'id_obe_cpl',
        'bobot_kontribusi',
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
        $query = ObeCpmkCpl::with([
            'obeCpl',
            'obeCpmk',
        ]);
        $filters = (array) Arr::get($criteria, 'filters', []);

        $this->applyKurikulumFilter($query, Arr::pull($filters, 'id_kurikulum'));

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: $filters,
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: ObeCpmkCplSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: ObeCpmkCplSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    private function applyKurikulumFilter(Builder $query, mixed $idKurikulum): void
    {
        if ($idKurikulum === null || $idKurikulum === '') {
            return;
        }

        $query->whereHas(
            'obeCpmk.kurikulumMatkul',
            static function (Builder $kurikulumMatkulQuery) use ($idKurikulum): void {
                $kurikulumMatkulQuery->where(
                    'm_kurikulum_matkul.id_kurikulum',
                    (int) $idKurikulum,
                );
            },
        );
    }
}
