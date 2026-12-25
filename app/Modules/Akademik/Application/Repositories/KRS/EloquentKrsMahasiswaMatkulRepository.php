<?php

namespace App\Modules\Akademik\Application\Repositories\KRS;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\KRS\KrsMahasiswaMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Support\KRS\KrsMahasiswaMatkulSearchCatalog;
use App\Modules\Akademik\Domain\Support\KRS\KrsMahasiswaMatkulSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentKrsMahasiswaMatkulRepository implements KrsMahasiswaMatkulRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_krs_mahasiswa',
        'id_matkul',
        'sks',
        'id_jadwal_kelas_matkul',
        'is_upload',
        'is_approve',
        'notes',
        'is_mbkm',
        'status',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'notes',
        'status',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = KrsMahasiswaMatkul::with([
    'krsMahasiswa',
    'matkul',
    'jadwalKelasMatkul',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: KrsMahasiswaMatkulSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: KrsMahasiswaMatkulSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}