<?php

namespace App\Modules\Akademik\Application\Queries\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\IndexJadwalKelasMatkulData;
use App\Modules\Akademik\Domain\Contracts\Jadwal\JadwalKelasMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasMatkulSearchCatalog;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasMatkulSortCatalog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetJadwalKelasMatkulListQuery
{
    private const FILTERABLE_FIELDS = [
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

    public function __construct(
        private JadwalKelasMatkulRepositoryInterface $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $scopedFilters
     */
    public function execute(IndexJadwalKelasMatkulData $criteria, array $scopedFilters = []): LengthAwarePaginator
    {
        $filters = $this->normalizeFilters($criteria->filters);

        return $this->repository->paginate(
            criteria: [
                'search' => $this->normalizeSearch($criteria->search),
                'filters' => $filters,
                'sort' => $this->normalizeSort($criteria->sortBy, $criteria->sortDirection),
                ...$scopedFilters,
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
        $searchableKeys = JadwalKelasMatkulSearchCatalog::searchableKeys();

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

        if ($sortBy === '' || $sortBy === null || ! in_array($sortBy, JadwalKelasMatkulSortCatalog::sortableKeys(), true)) {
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
