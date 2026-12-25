<?php

namespace App\Modules\Akademik\Application\Queries\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexObeRpsPertemuanCpmkData;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeRpsPertemuanCpmkRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeRpsPertemuanCpmkSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeRpsPertemuanCpmkSortCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetObeRpsPertemuanCpmkListQuery
{
    private const FILTERABLE_FIELDS = [
        'id_obe_rps_pertemuan',
        'id_obe_cpmk_cpl',
        'id_obe_sub_cpmk',
    ];

    public function __construct(
        private ObeRpsPertemuanCpmkRepositoryInterface $repository,
    ) {}

    /**
     * @param array<string, mixed> $scopedFilters
     */
    public function execute(IndexObeRpsPertemuanCpmkData $criteria, array $scopedFilters = []): LengthAwarePaginator
    {
        $filters = $this->normalizeFilters($criteria->filters);

        foreach ($scopedFilters as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $filters[(string) $key] = $value;
        }

        return $this->repository->paginate(
            criteria: [
                'search' => $this->normalizeSearch($criteria->search),
                'filters' => $filters,
                'sort' => $this->normalizeSort($criteria->sortBy, $criteria->sortDirection),
            ],
            perPage: $this->normalizePerPage($criteria->perPage),
            page: $this->normalizePage($criteria->page),
        );
    }

    private function normalizeSearch(?string $search): ?string
    {
        $search = trim((string) $search);

        return $search === '' ? null : $search;
    }

    private function normalizeFilters(array $filters): array
    {
        $normalized = [];
        $searchableKeys = ObeRpsPertemuanCpmkSearchCatalog::searchableKeys();

        foreach ($filters as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $isDirectField = in_array($key, self::FILTERABLE_FIELDS, true);
            $isSearchAlias = in_array($key, $searchableKeys, true);

            if (! $isDirectField && ! $isSearchAlias) {
                continue;
            }

            if ($isSearchAlias && ! $isDirectField && (! is_array($value) || ! array_key_exists('search', $value))) {
                continue;
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    private function normalizeSort(?string $sortBy, ?string $sortDirection): array
    {
        $sortBy = is_string($sortBy) ? trim($sortBy) : null;

        if ($sortBy === '' || $sortBy === null || ! in_array($sortBy, ObeRpsPertemuanCpmkSortCatalog::sortableKeys(), true)) {
            return [];
        }

        return [$sortBy => strtolower((string) $sortDirection) === 'asc' ? 'asc' : 'desc'];
    }

    private function normalizePage(int $page): int
    {
        return max($page, 1);
    }

    private function normalizePerPage(int $perPage): int
    {
        $maxPerPage = (int) config('core.api.max_per_page', 100);

        return min(max($perPage, 1), $maxPerPage);
    }
}