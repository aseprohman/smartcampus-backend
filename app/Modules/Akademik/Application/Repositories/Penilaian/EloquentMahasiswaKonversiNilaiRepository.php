<?php

namespace App\Modules\Akademik\Application\Repositories\Penilaian;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Penilaian\MahasiswaKonversiNilaiRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Penilaian\MahasiswaKonversiNilaiSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\MahasiswaKonversiNilaiSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversiNilai;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMahasiswaKonversiNilaiRepository implements MahasiswaKonversiNilaiRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_mahasiswa_konversi',
        'kode_mk_asal',
        'mk_asal',
        'sks_asal',
        'nilai_asal',
        'id_matkul',
        'nilai',
        'grade',
        'sks',
        'nilai_huruf_asal',
        'id_feeder',
        'id_transfer',
        'id_konversi_aktivitas',
        'id_anggota',
        'is_kampus_merdeka',
        'id_tahun_akademik',
        'is_upload',
        'nilai_angka',
        'is_copy',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'kode_mk_asal',
        'mk_asal',
        'grade',
        'nilai_huruf_asal',
        'id_feeder',
        'id_transfer',
        'id_konversi_aktivitas',
        'id_anggota',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MahasiswaKonversiNilai::with([
    'mahasiswaKonversi',
    'matkul',
    'tahunAkademik',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MahasiswaKonversiNilaiSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MahasiswaKonversiNilaiSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}