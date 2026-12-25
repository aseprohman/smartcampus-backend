<?php

namespace App\Modules\Akademik\Application\Repositories\Aktivitas;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitaSearchCatalog;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitaSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitas;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMahasiswaAktivitasRepository implements MahasiswaAktivitasRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'is_flagship',
        'is_kelompok',
        'id_jenis_aktivitas',
        'id_prodi',
        'id_tahun_akademik',
        'judul',
        'keterangan',
        'lokasi',
        'sk_tugas',
        'tanggal_sk_tugas',
        'tanggal_mulai',
        'tanggal_selesai',
        'id_feeder',
        'is_approved',
        'status',
        'datas',
        'is_mbkm',
        'jenis_anggota',
        'is_upload',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'judul',
        'keterangan',
        'lokasi',
        'sk_tugas',
        'id_feeder',
        'jenis_anggota',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MahasiswaAktivitas::query()
            ->with(['jenisAktivitas', 'prodi', 'tahunAkademik'])
            ->withCount(['mahasiswaAktivitasPersonel', 'mahasiswaAktivitasPembimbing']);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MahasiswaAktivitaSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MahasiswaAktivitaSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
