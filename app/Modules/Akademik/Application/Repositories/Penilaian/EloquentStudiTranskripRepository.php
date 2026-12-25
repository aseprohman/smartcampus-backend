<?php

namespace App\Modules\Akademik\Application\Repositories\Penilaian;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Penilaian\StudiTranskripRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskrip;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentStudiTranskripRepository implements StudiTranskripRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_mahasiswa',
        'nomor_ijasah',
        'nomor_transkrip',
        'tgl_lulus',
        'total_sks',
        'ipk',
        'judul_ind',
        'judul_en',
        'kota',
        'tanggal',
        'ketua_baak',
        'nidn_baak',
        'is_final',
        'jalur',
        'bimbingan_awal',
        'bimbingan_akhir',
        'keterangan',
        'skhun',
        'no_peserta_ujian',
        'sert_prof',
        'a_pindah_mhs_asing',
        'id_pt_asal',
        'id_prodi_asal',
        'bidang_mayor',
        'bidang_minor',
        'no_sertifikat_profesi',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'nomor_ijasah',
        'nomor_transkrip',
        'judul_ind',
        'judul_en',
        'kota',
        'ketua_baak',
        'nidn_baak',
        'keterangan',
        'skhun',
        'no_peserta_ujian',
        'sert_prof',
        'a_pindah_mhs_asing',
        'bidang_mayor',
        'bidang_minor',
        'no_sertifikat_profesi',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = StudiTranskrip::with([
            'mahasiswa.hrBiodata','mahasiswa.prodi','mahasiswa.periodeMasuk',
        ]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: StudiTranskripSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: StudiTranskripSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
