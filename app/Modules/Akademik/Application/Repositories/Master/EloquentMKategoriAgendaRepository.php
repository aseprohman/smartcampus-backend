<?php

namespace App\Modules\Akademik\Application\Repositories\Master;

use App\Modules\Akademik\Domain\Contracts\Master\MKategoriAgendaRepositoryInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MKategoriAgenda;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EloquentMKategoriAgendaRepository implements MKategoriAgendaRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const ALLOWED_SORTS = [
        'id' => 'id',
        'kategori_agenda' => 'kategori_agenda',
        'is_active' => 'is_active',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
    ];

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MKategoriAgenda::query();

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
            $builder
                ->where('kategori_agenda', 'ilike', $term);
        });
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters === []) {
            return;
        }

        if (array_key_exists('kategori_agenda', $filters)) {
            $this->applyWhereInOrEquals($query, 'kategori_agenda', $filters['kategori_agenda']);
        }

        if (array_key_exists('is_active', $filters)) {
            $this->applyWhereInOrEquals($query, 'is_active', $filters['is_active']);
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