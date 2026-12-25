<?php

namespace App\Modules\Akademik\Application\Repositories\Mahasiswa;

use App\Modules\Akademik\Domain\Contracts\Mahasiswa\MahasiswaKelasRepositoryInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa\MahasiswaKelas;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EloquentMahasiswaKelasRepository implements MahasiswaKelasRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const ALLOWED_SORTS = [
        'id' => 'id',
        'kelas' => 'kelas',
        'jumlah' => 'jumlah',
        'id_program_kuliah' => 'id_program_kuliah',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
    ];

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MahasiswaKelas::query();

        $this->applySearch($query, Arr::get($criteria, 'search'));
        $this->applyFilters($query, (array) Arr::get($criteria, 'filters', []));
        $this->applySort($query, Arr::get($criteria, 'sort'));

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    private function applySearch(Builder $query, mixed $search): void
    {
        $search = trim((string) $search);

        if ($search === '') {
            return;
        }

        $term = '%' . $search . '%';

        $query->where(function (Builder $builder) use ($term): void {
            $builder->where('kelas', 'ilike', $term)
            ;
        });
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters === []) {
            return;
        }

        if (array_key_exists('kelas', $filters)) {
            $this->applyWhereInOrEquals($query, 'kelas', $filters['kelas']);
        }

        if (array_key_exists('jumlah', $filters)) {
            $this->applyWhereInOrEquals($query, 'jumlah', $filters['jumlah']);
        }

        if (array_key_exists('id_program_kuliah', $filters)) {
            $this->applyWhereInOrEquals($query, 'id_program_kuliah', $filters['id_program_kuliah']);
        }
    }

    private function applySort(Builder $query, mixed $sort): void
    {
        $sort = $this->normalizeSort($sort);

        if ($sort === []) {
            $sort = self::DEFAULT_SORT;
        }

        foreach ($sort as $column => $direction) {
            if (! array_key_exists($column, self::ALLOWED_SORTS)) {
                continue;
            }

            $query->orderBy(self::ALLOWED_SORTS[$column], $this->normalizeDirection($direction));
        }
    }

    private function applyWhereInOrEquals(Builder $query, string $column, mixed $value): void
    {
        if (is_array($value)) {
            $values = array_values(array_filter($value, static fn ($item): bool => $item !== null && $item !== ''));

            if ($values !== []) {
                $query->whereIn($column, $values);
            }

            return;
        }

        if ($value !== null && $value !== '') {
            $query->where($column, $value);
        }
    }

    /**
     * @return array<string, string>
     */
    private function normalizeSort(mixed $sort): array
    {
        if (is_string($sort)) {
            $sort = trim($sort);

            return $sort === '' ? [] : [$sort => 'asc'];
        }

        if (! is_array($sort)) {
            return [];
        }

        $normalized = [];

        foreach ($sort as $key => $direction) {
            if (is_int($key)) {
                $column = ltrim((string) $direction, '-');
                $normalized[$column] = str_starts_with((string) $direction, '-') ? 'desc' : 'asc';
                continue;
            }

            $normalized[(string) $key] = (string) $direction;
        }

        return $normalized;
    }

    private function normalizeDirection(mixed $direction): string
    {
        return strtolower((string) $direction) === 'desc' ? 'desc' : 'asc';
    }
}