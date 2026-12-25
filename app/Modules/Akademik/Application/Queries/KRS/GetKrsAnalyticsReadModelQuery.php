<?php

namespace App\Modules\Akademik\Application\Queries\KRS;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Support\KRS\KrsAnalyticsSearchCatalog;
use App\Modules\Akademik\Domain\Support\KRS\KrsAnalyticsSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwMonitoringKrsMahasiswaAktif;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwResumeKrsSemester;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwResumeStudiAngkatan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

final readonly class GetKrsAnalyticsReadModelQuery
{
    public function __construct(
        private EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    /** @param array<string, mixed> $criteria */
    public function monitoring(array $criteria): LengthAwarePaginator
    {
        return $this->paginate(VwMonitoringKrsMahasiswaAktif::query(), $criteria, [
            'id_mahasiswa', 'id_prodi', 'id_prodi_kelas', 'id_periode_masuk', 'nim', 'nama',
        ], ['nim', 'nama', 'prodi', 'prodi_kelas', 'angkatan'], [
            'id_mahasiswa', 'id_prodi', 'id_prodi_kelas', 'id_periode_masuk', 'nim',
            'nama', 'prodi', 'angkatan', 'jumlah_tidak_ikut_krs',
        ], ['id_mahasiswa' => 'asc']);
    }

    /** @param array<string, mixed> $criteria */
    public function kontrakMahasiswa(array $criteria): LengthAwarePaginator
    {
        return $this->paginate(VwResumeKrsSemester::query(), $criteria, [
            'id_mahasiswa', 'id_prodi', 'id_prodi_kelas', 'id_tahun_akademik', 'nim', 'nama',
        ], ['nim', 'nama', 'kode_prodi', 'prodi', 'prodi_kelas', 'tahun_akademik'], [
            'id_krs_mahasiswa', 'id_mahasiswa', 'id_prodi', 'id_prodi_kelas',
            'id_tahun_akademik', 'nim', 'nama', 'kode_prodi', 'prodi', 'prodi_kelas',
            'tahun_akademik', 'status_krs', 'tgl_approve', 'jumlah_mk_diajukan',
            'jumlah_mk_approve', 'jumlah_mk_draft', 'jumlah_mk_reject',
            'jumlah_sks_diajukan', 'jumlah_sks_approve', 'jumlah_sks_draft',
            'jumlah_sks_reject', 'persentase_mk_approve', 'persentase_sks_approve',
            'krs_created_at', 'krs_updated_at',
        ], ['id_tahun_akademik' => 'desc', 'id_krs_mahasiswa' => 'desc']);
    }

    /** @param array<string, mixed> $criteria */
    public function resume(array $criteria): LengthAwarePaginator
    {
        return $this->paginate(VwResumeStudiAngkatan::query(), $criteria, [
            'id_prodi', 'id_prodi_kelas', 'id_periode_masuk',
        ], ['kode_prodi', 'prodi', 'prodi_kelas', 'angkatan'], [
            'id_prodi', 'kode_prodi', 'prodi', 'id_prodi_kelas', 'prodi_kelas',
            'id_periode_masuk', 'tahun_angkatan', 'angkatan', 'jumlah_mahasiswa',
            'jumlah_aktif', 'jumlah_nonaktif', 'jumlah_lulus', 'jumlah_keluar',
            'persentase_aktif', 'persentase_nonaktif', 'persentase_lulus',
            'persentase_keluar',
        ], ['tahun_angkatan' => 'desc', 'id_prodi' => 'asc', 'id_prodi_kelas' => 'asc']);
    }

    /**
     * @param Builder<*> $query
     * @param  array<string, mixed>  $criteria
     * @param  list<string>  $filterable
     * @param  list<string>  $textSearchable
     * @param  list<string>  $sortable
     * @param  array<string, string>  $defaultSort
     */
    private function paginate(Builder $query, array $criteria, array $filterable, array $textSearchable, array $sortable, array $defaultSort): LengthAwarePaginator
    {
        $searchableMap = array_intersect_key(
            KrsAnalyticsSearchCatalog::searchableMap(),
            array_flip($filterable),
        );
        $sortableMap = array_intersect_key(
            KrsAnalyticsSortCatalog::sortableMap(),
            array_flip($sortable),
        );

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: $filterable,
            textSearchColumns: $textSearchable,
            searchableMap: $searchableMap,
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: $sortableMap,
            defaultSort: $defaultSort,
        );

        return $query->paginate(
            perPage: min(max((int) ($criteria['per_page'] ?? 15), 1), (int) config('core.api.max_per_page', 100)),
            columns: ['*'],
            pageName: 'page',
            page: max((int) ($criteria['page'] ?? 1), 1),
        );
    }
}
