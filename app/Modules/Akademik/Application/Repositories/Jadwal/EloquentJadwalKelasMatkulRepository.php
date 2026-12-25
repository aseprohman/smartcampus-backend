<?php

namespace App\Modules\Akademik\Application\Repositories\Jadwal;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Jadwal\JadwalKelasMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasMatkulSearchCatalog;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasMatkulSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class EloquentJadwalKelasMatkulRepository implements JadwalKelasMatkulRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_program_kuliah',
        'id_prodi',
        'id_prodi_kelas',
        'id_tahun_akademik',
        'id_matkul',
        'kelas',
        'id_hari',
        'id_ruangan',
        'sks',
        'jam_start',
        'jam_end',
        'tgl_mulai',
        'jml_pertemuan',
        'jml_pengajar',
        'codegen',
        'is_final',
        'is_dateplan',
        'css_class',
        'id_dosen',
        'id_feeder',
        'is_validasi',
        'is_online',
        'tgl_akhir',
        'tgl_tutup',
        'kapasitas',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'kelas',
        'codegen',
        'css_class',
        'id_dosen',
        'id_feeder',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = JadwalKelasMatkul::query()
            ->leftJoinSub(
                DB::table('vw_jadwal_pertemuan')->select([
                    'id_jadwal_kelas_matkul',
                    'jml_pertemuan as jml_pertemuan_realisasi',
                    'is_uts',
                    'is_uas',
                ]),
                'jadwal_pertemuan',
                'jadwal_pertemuan.id_jadwal_kelas_matkul',
                '=',
                'jadwal_kelas_matkul.id',
            )
            ->select([
                'jadwal_kelas_matkul.*',
                'jadwal_pertemuan.jml_pertemuan_realisasi',
                'jadwal_pertemuan.is_uts',
                'jadwal_pertemuan.is_uas',
            ])
            ->with([
                'programKuliah.tahunAkademik',
                'tahunAkademik',
                'matkul',
                'hari',
                'ruangan',
                'prodi',
                'prodiKelas',
                'jadwalKelasDosen.dosen.hrBiodata',
            ]);

        if (array_key_exists('allowed_ids', $criteria)) {
            $query->whereIn('jadwal_kelas_matkul.id', (array) $criteria['allowed_ids']);
        }

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: JadwalKelasMatkulSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: JadwalKelasMatkulSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
