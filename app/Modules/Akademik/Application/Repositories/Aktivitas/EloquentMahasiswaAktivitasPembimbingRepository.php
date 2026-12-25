<?php

namespace App\Modules\Akademik\Application\Repositories\Aktivitas;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasPembimbingRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitasPembimbingSearchCatalog;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitasPembimbingSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPembimbing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMahasiswaAktivitasPembimbingRepository implements MahasiswaAktivitasPembimbingRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_mahasiswa_aktivitas',
        'id_pembimbing',
        'pembimbing_ke',
        'id_kategori_kegiatan',
        'is_upload',
        'id_feeder',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'id_feeder',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MahasiswaAktivitasPembimbing::with(['pembimbing.hrBiodata', 'kategoriKegiatan']);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MahasiswaAktivitasPembimbingSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MahasiswaAktivitasPembimbingSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
