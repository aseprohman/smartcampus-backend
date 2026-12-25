<?php

namespace App\Modules\Akademik\Application\Repositories\Jadwal;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Jadwal\JadwalKelasDosenRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasDosenSearchCatalog;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasDosenSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasDosen;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentJadwalKelasDosenRepository implements JadwalKelasDosenRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_jadwal_kelas_matkul',
        'id_dosen',
        'is_primary',
        'is_upload',
        'id_aktivitas_mengajar',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'id_aktivitas_mengajar',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = JadwalKelasDosen::with([
    'jadwalKelasMatkul',
    'dosen',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: JadwalKelasDosenSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: JadwalKelasDosenSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}