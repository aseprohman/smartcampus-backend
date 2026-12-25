<?php

namespace App\Modules\Akademik\Application\Repositories\Aktivitas;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasLogbookDokumentasiRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitasLogbookDokumentasiSearchCatalog;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitasLogbookDokumentasiSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbookDokumentasi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class EloquentMahasiswaAktivitasLogbookDokumentasiRepository implements MahasiswaAktivitasLogbookDokumentasiRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'id_mahasiswa_aktivitas_logbook',
        'id_file',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        // No text-searchable columns detected from schema.
    ];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MahasiswaAktivitasLogbookDokumentasi::with('file');

        $this->searchApplier->apply(
            $query,
            search: Arr::get($criteria, 'search'),
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE_COLUMNS,
            textSearchColumns: self::TEXT_SEARCH_COLUMNS,
            searchableMap: MahasiswaAktivitasLogbookDokumentasiSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: MahasiswaAktivitasLogbookDokumentasiSortCatalog::sortableMap(),
            defaultSort: self::DEFAULT_SORT,
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
