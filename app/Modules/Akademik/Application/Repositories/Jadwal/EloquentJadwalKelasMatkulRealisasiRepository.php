<?php

// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Application\Repositories\Jadwal;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Jadwal\JadwalKelasMatkulRealisasiRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasMatkulRealisasiSearchCatalog;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasMatkulRealisasiSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkulRealisasi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentJadwalKelasMatkulRealisasiRepository implements JadwalKelasMatkulRealisasiRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_jadwal_kelas_matkul_planning',
        'tanggal',
        'id_matkul',
        'sks',
        'id_ruangan',
        'jam_start',
        'jam_end',
        'id_dosen_pengawas',
        'is_uts',
        'is_uas',
        'is_online',
        'webinar',
        'id_zoom_meeting',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'webinar',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = JadwalKelasMatkulRealisasi::with([
            'planning.jadwalKelasMatkul.prodi',
            'planning.jadwalKelasMatkul.prodiKelas',
            'planning.jadwalKelasMatkul.tahunAkademik',
            'dosenPengawas',
            'matkul',
            'ruangan',
        ]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: JadwalKelasMatkulRealisasiSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: JadwalKelasMatkulRealisasiSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
