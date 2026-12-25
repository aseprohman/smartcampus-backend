<?php

namespace App\Modules\Akademik\Application\Repositories\Dosen;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Dosen\DosenMengajarRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Dosen\DosenMengajarSearchCatalog;
use App\Modules\Akademik\Domain\Support\Dosen\DosenMengajarSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMengajar;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentDosenMengajarRepository implements DosenMengajarRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_dosen',
        'id_tahun_akademik',
        'id_matkul',
        'id_jadwal_kelas_matkul',
        'nama_kelas',
        'rencana_pertemuan',
        'realisasi_pertemuan',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'nama_kelas',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = DosenMengajar::with([
    'dosen',
    'tahunAkademik',
    'matkul',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: DosenMengajarSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: DosenMengajarSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}