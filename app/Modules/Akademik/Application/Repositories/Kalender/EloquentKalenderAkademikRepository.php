<?php

namespace App\Modules\Akademik\Application\Repositories\Kalender;

use App\Core\Application\Support\EloquentQuery\EloquentCriteriaSearchApplier;
use App\Core\Application\Support\EloquentQuery\EloquentRelationSortApplier;
use App\Modules\Akademik\Domain\Contracts\Kalender\KalenderAkademikRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kalender\KalenderAkademikSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kalender\KalenderAkademikSortCatalog;
use App\Modules\Akademik\Infrastructure\Eloquent\Kalender\KalenderAkademik;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

final class EloquentKalenderAkademikRepository implements KalenderAkademikRepositoryInterface
{
    private const FILTERABLE = ['id_tahun_akademik', 'id_agenda_akademik', 'keterangan', 'periode_start', 'periode_end'];

    public function __construct(
        private readonly EloquentCriteriaSearchApplier $searchApplier = new EloquentCriteriaSearchApplier,
        private readonly EloquentRelationSortApplier $sortApplier = new EloquentRelationSortApplier,
    ) {}

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = KalenderAkademik::with(['tahunAkademik', 'agendaAkademik.kategoriAgenda', 'fileDokumen']);
        $search = trim((string) Arr::get($criteria, 'search'));

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $term = '%'.$search.'%';
                $builder->where('keterangan', 'ilike', $term)
                    ->orWhereHas('agendaAkademik', function (Builder $agenda) use ($term): void {
                        $agenda->where('agenda_akademik', 'ilike', $term)
                            ->orWhereHas('kategoriAgenda', fn (Builder $category) => $category->where('kategori_agenda', 'ilike', $term));
                    });
            });
        }

        $this->searchApplier->apply(
            $query,
            search: null,
            filters: (array) Arr::get($criteria, 'filters', []),
            filterableColumns: self::FILTERABLE,
            textSearchColumns: ['keterangan'],
            searchableMap: KalenderAkademikSearchCatalog::searchableMap(),
        );
        $this->sortApplier->apply(
            $query,
            sort: Arr::get($criteria, 'sort'),
            sortableMap: KalenderAkademikSortCatalog::sortableMap(),
            defaultSort: ['periode_start' => 'asc', 'id' => 'asc'],
        );

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
