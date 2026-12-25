<?php

namespace App\Modules\Akademik\Application\Repositories\Master;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Master\ProgramKuliahRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Master\ProgramKuliahSearchCatalog;
use App\Modules\Akademik\Domain\Support\Master\ProgramKuliahSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\ProgramKuliah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentProgramKuliahRepository implements ProgramKuliahRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_prodi',
        'id_tahun_akademik',
        'is_active',
        'quotas',
        'info',
        'id_prodi_kelas',
        'id_kurikulum',
        'target_mahasiswa',
        'jml_ikut_seleksi',
        'jml_lulus_seleksi',
        'jml_daftar_ulang',
        'jml_mundur',
        'jml_mgu_pertemuan',
        'tgl_awal',
        'tgl_akhir',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        // No text-searchable columns detected from schema.
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function findIdByAcademicPlacement(
        int $prodiId,
        int $prodiKelasId,
        int $tahunAkademikId,
    ): ?int {
        $id = ProgramKuliah::query()
            ->where('id_prodi', $prodiId)
            ->where('id_prodi_kelas', $prodiKelasId)
            ->where('id_tahun_akademik', $tahunAkademikId)
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = ProgramKuliah::with([
    'prodi',
    'tahunAkademik',
    'prodiKelas',
    'kurikulum',
]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: ProgramKuliahSearchCatalog::searchableMap(),
        );
        $this->applyRelatedTextSearch($query, Arr::get($criteria, 'search'));
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: ProgramKuliahSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    private function applyRelatedTextSearch(Builder $query, mixed $search): void
    {
        $search = trim((string) $search);

        if ($search === '') {
            return;
        }

        $term = '%' . $search . '%';

        $query->where(function (Builder $builder) use ($term): void {
            $builder
                ->whereHas('prodi', function (Builder $relationQuery) use ($term): void {
                    $relationQuery
                        ->where('prodi', 'ilike', $term)
                        ->orWhere('kode', 'ilike', $term)
                        ->orWhere('kode_dikti', 'ilike', $term);
                })
                ->orWhereHas('prodiKelas', function (Builder $relationQuery) use ($term): void {
                    $relationQuery
                        ->where('kelas', 'ilike', $term)
                        ->orWhere('keterangan', 'ilike', $term);
                })
                ->orWhereHas('tahunAkademik', function (Builder $relationQuery) use ($term): void {
                    $relationQuery
                        ->whereRaw('CAST(tahun_1 AS TEXT) ILIKE ?', [$term])
                        ->orWhereRaw('CAST(tahun_2 AS TEXT) ILIKE ?', [$term])
                        ->orWhere('jenis', 'ilike', $term);
                });
        });
    }
}
