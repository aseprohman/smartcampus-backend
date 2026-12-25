<?php

namespace App\Modules\Akademik\Application\Repositories\Penilaian;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Penilaian\MahasiswaKonversiRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Penilaian\MahasiswaKonversiSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\MahasiswaKonversiSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMahasiswaKonversiRepository implements MahasiswaKonversiRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_mahasiswa',
        'is_valid',
        'id_pt_asal',
        'id_prodi_all',
        'datas',
        'notes',
        'id_mahasiswa_aktivitas',
        'id_tahun_akademik',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'notes',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MahasiswaKonversi::with([
            'mahasiswa.prodi',
            'mahasiswa.hrBiodata',
            'ptAsal',
            'prodiAll',
            'mahasiswaAktivitas',
            'tahunAkademik',
        ]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MahasiswaKonversiSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MahasiswaKonversiSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
