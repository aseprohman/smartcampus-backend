<?php

namespace App\Modules\Akademik\Application\Queries\Kalender;

use App\Modules\Akademik\Application\DTO\Kalender\IndexKalenderAkademikData;
use App\Modules\Akademik\Domain\Contracts\Kalender\KalenderAkademikRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kalender\KalenderAkademikSortCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetKalenderAkademikListQuery
{
    public function __construct(private KalenderAkademikRepositoryInterface $repository) {}

    public function execute(IndexKalenderAkademikData $data): LengthAwarePaginator
    {
        $sort = in_array($data->sortBy, KalenderAkademikSortCatalog::sortableKeys(), true)
            ? [$data->sortBy => strtolower((string) $data->sortDirection) === 'desc' ? 'desc' : 'asc']
            : [];

        return $this->repository->paginate(
            ['search' => trim((string) $data->search), 'filters' => $data->filters, 'sort' => $sort],
            min(max($data->perPage, 1), (int) config('core.api.max_per_page', 100)),
            max($data->page, 1),
        );
    }
}
