<?php

namespace App\Modules\Akademik\Application\Repositories\Penilaian;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Penilaian\StudiTranskripNilaiRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripNilaiSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripNilaiSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskripNilai;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentStudiTranskripNilaiRepository implements StudiTranskripNilaiRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_matkul',
        'bobot',
        'grade',
        'is_lulus',
        'semester',
        'id_studi_transkrip',
        'nilai',
        'sks',
        'id_konversi_aktivitas',
        'id_nilai_transfer',
        'id_jadwal_kelas_matkul',
        'id_mahasiswa',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'grade',
        'id_konversi_aktivitas',
        'id_nilai_transfer',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = StudiTranskripNilai::with([
    'matkul',
    'studiTranskrip',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: StudiTranskripNilaiSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: StudiTranskripNilaiSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}