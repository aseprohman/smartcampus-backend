<?php

namespace App\Modules\Akademik\Application\Repositories\Master;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Master\MNilaiBobotRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Master\MNilaiBobotSearchCatalog;
use App\Modules\Akademik\Domain\Support\Master\MNilaiBobotSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MNilaiBobot;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMNilaiBobotRepository implements MNilaiBobotRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'nilai_min',
        'nilai_max',
        'bobot',
        'grade',
        'predikat_ind',
        'predikat_eng',
        'is_lulus',
        'tgl_mulai',
        'tgl_akhir',
        'id_prodi',
        'id_feeder',
        'is_upload',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'grade',
        'predikat_ind',
        'predikat_eng',
        'id_feeder',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MNilaiBobot::with('prodi');

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MNilaiBobotSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MNilaiBobotSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
