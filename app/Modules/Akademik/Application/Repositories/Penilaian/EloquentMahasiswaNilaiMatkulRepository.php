<?php

namespace App\Modules\Akademik\Application\Repositories\Penilaian;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Penilaian\MahasiswaNilaiMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Penilaian\MahasiswaNilaiMatkulSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\MahasiswaNilaiMatkulSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMahasiswaNilaiMatkulRepository implements MahasiswaNilaiMatkulRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_mahasiswa',
        'id_tahun_akademik',
        'id_matkul',
        'nilai',
        'bobot',
        'grade',
        'is_lulus',
        'is_publish',
        'is_final',
        'semester',
        'id_krs_mahasiswa_matkul',
        'is_upload',
        'is_konversi',
        'id_mahasiswa_konversi_nilai',
        'is_transfer',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'grade',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MahasiswaNilaiMatkul::with([
    'mahasiswa',
    'krsMahasiswaMatkul',
    'tahunAkademik',
    'matkul',
    'mahasiswaKonversiNilai',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MahasiswaNilaiMatkulSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MahasiswaNilaiMatkulSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}