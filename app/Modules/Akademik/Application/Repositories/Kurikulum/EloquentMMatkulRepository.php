<?php

namespace App\Modules\Akademik\Application\Repositories\Kurikulum;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\MMatkulSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\MMatkulSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMMatkulRepository implements MMatkulRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'kode',
        'nama_matkul_ind',
        'singkatan_matkul_ind',
        'nama_matkul_eng',
        'singkatan_matkul_eng',
        'sks_teori',
        'sks_praktikum',
        'sks_praktikum_lapangan',
        'is_active',
        'min_bobot',
        'id_matkul_sifat',
        'id_matkul_kelompok',
        'id_kurikulum_jenis',
        'info',
        'sks_simulasi',
        'min_ipk',
        'jml_pertemuan',
        'semester',
        'ada_sap',
        'ada_silabus',
        'ada_bahan_ajar',
        'ada_acara_praktek',
        'ada_diktat',
        'id_feeder',
        'is_change',
        'id_prodi',
        'is_wajib',
        'is_matkul_praktikum',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'kode',
        'nama_matkul_ind',
        'singkatan_matkul_ind',
        'nama_matkul_eng',
        'singkatan_matkul_eng',
        'id_feeder',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MMatkul::with([
    'matkulSifat',
    'matkulKelompok',
    'kurikulumJenis',
    'prodi',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MMatkulSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MMatkulSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}