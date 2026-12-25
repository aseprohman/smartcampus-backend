<?php

namespace App\Modules\Akademik\Application\Repositories\KRS;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\KRS\KrsMahasiswaRepositoryInterface;
use App\Modules\Akademik\Domain\Support\KRS\KrsMahasiswaSearchCatalog;
use App\Modules\Akademik\Domain\Support\KRS\KrsMahasiswaSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentKrsMahasiswaRepository implements KrsMahasiswaRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_prodi',
        'id_mahasiswa',
        'id_tahun_akademik',
        'is_approve',
        'is_mbkm',
        'keterangan',
        'tgl_approve',
        'status',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'keterangan',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = KrsMahasiswa::with([
    'mahasiswa',
    'prodi',
    'tahunAkademik',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: KrsMahasiswaSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: KrsMahasiswaSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}