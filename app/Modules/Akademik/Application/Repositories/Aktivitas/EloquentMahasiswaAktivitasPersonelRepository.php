<?php

namespace App\Modules\Akademik\Application\Repositories\Aktivitas;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasPersonelRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitasPersonelSearchCatalog;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitasPersonelSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPersonel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMahasiswaAktivitasPersonelRepository implements MahasiswaAktivitasPersonelRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_mahasiswa_aktivitas',
        'id_mahasiswa',
        'jenis_peran',
        'id_feeder',
        'nama_jenis_peran',
        'id_anggota',
        'is_upload',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'id_feeder',
        'nama_jenis_peran',
        'id_anggota',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MahasiswaAktivitasPersonel::with([
            'mahasiswaAktivitas',
            'mahasiswa',
        ]);

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MahasiswaAktivitasPersonelSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MahasiswaAktivitasPersonelSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
