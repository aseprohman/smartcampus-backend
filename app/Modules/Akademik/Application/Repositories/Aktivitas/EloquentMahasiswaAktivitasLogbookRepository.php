<?php

namespace App\Modules\Akademik\Application\Repositories\Aktivitas;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasLogbookRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitasLogbookSearchCatalog;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitasLogbookSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbook;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMahasiswaAktivitasLogbookRepository implements MahasiswaAktivitasLogbookRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_mahasiswa_aktivitas_personel',
        'is_harian',
        'tanggal',
        'sampai',
        'uraian_aktivitas',
        'kendala',
        'notes',
        'is_hadir',
        'alasan_absen',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'uraian_aktivitas',
        'kendala',
        'notes',
        'alasan_absen',
        'created_by',
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $filters = (array) Arr::get($criteria, 'filters', []);
        $activityId = Arr::pull($filters, 'id_mahasiswa_aktivitas');

        $query = MahasiswaAktivitasLogbook::query()
            ->with([
                'mahasiswaAktivitasPersonel.mahasiswa.hrBiodata',
                'dokumentasi.file',
            ])
            ->withCount('dokumentasi');

        if ($activityId !== null && $activityId !== '') {
            $query->whereHas(
                'mahasiswaAktivitasPersonel',
                fn ($personelQuery) => $personelQuery->where('id_mahasiswa_aktivitas', $activityId)
            );
        }

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: $filters,
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MahasiswaAktivitasLogbookSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MahasiswaAktivitasLogbookSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
