<?php

namespace App\Modules\Akademik\Application\Repositories\Dosen;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Dosen\DosenPenugasanRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Dosen\DosenPenugasanSearchCatalog;
use App\Modules\Akademik\Domain\Support\Dosen\DosenPenugasanSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenPenugasan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentDosenPenugasanRepository implements DosenPenugasanRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_dosen',
        'nomor',
        'tanggal',
        'tanggal_mulai',
        'tahun',
        'tgl_create',
        'tgl_ptk_keluar',
        'id_stat_pegawai',
        'id_jns_keluar',
        'id_ikatan_kerja',
        'id_registrasi_dosen',
        'id_prodi',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'nomor',
        'id_registrasi_dosen',
        'id_prodi',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = DosenPenugasan::with([
    'dosen',
    'ikatanKerja',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: DosenPenugasanSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: DosenPenugasanSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}