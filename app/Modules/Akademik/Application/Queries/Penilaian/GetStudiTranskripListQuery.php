<?php

namespace App\Modules\Akademik\Application\Queries\Penilaian;

use App\Modules\Akademik\Application\DTO\Penilaian\IndexStudiTranskripData;
use App\Modules\Akademik\Domain\Contracts\Penilaian\StudiTranskripRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripSortCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetStudiTranskripListQuery
{
    private const FILTERABLE_FIELDS = [
        'id_mahasiswa',
        'nomor_ijasah',
        'nomor_transkrip',
        'tgl_lulus',
        'total_sks',
        'ipk',
        'judul_ind',
        'judul_en',
        'kota',
        'tanggal',
        'ketua_baak',
        'nidn_baak',
        'is_final',
        'jalur',
        'bimbingan_awal',
        'bimbingan_akhir',
        'keterangan',
        'skhun',
        'no_peserta_ujian',
        'sert_prof',
        'a_pindah_mhs_asing',
        'id_pt_asal',
        'id_prodi_asal',
        'bidang_mayor',
        'bidang_minor',
        'no_sertifikat_profesi',
    ];

    public function __construct(
        private StudiTranskripRepositoryInterface $repository,
    ) {}

    /**
     * @param array<string, mixed> $scopedFilters
     */
    public function execute(IndexStudiTranskripData $criteria, array $scopedFilters = []): LengthAwarePaginator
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
        $searchableKeys = StudiTranskripSearchCatalog::searchableKeys();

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

        if ($sortBy === '' || $sortBy === null || ! in_array($sortBy, StudiTranskripSortCatalog::sortableKeys(), true)) {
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