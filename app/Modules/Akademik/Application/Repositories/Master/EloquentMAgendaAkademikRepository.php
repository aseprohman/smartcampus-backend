<?php

// Generated baseline customized by backend-builder; reconcile changes before regeneration.

namespace App\Modules\Akademik\Application\Repositories\Master;

use App\Modules\Akademik\Domain\Contracts\Master\MAgendaAkademikRepositoryInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MAgendaAkademik;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EloquentMAgendaAkademikRepository implements MAgendaAkademikRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const ALLOWED_SORTS = [
        'id' => 'id',
        'agenda_akademik' => 'agenda_akademik',
        'keterangan' => 'keterangan',
        'ordering' => 'ordering',
        'id_kategori_agenda' => 'id_kategori_agenda',
        'is_active' => 'is_active',
        'keycode' => 'keycode',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
    ];

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = MAgendaAkademik::with('kategoriAgenda');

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
                ->where('agenda_akademik', 'ilike', $term)
                ->orWhere('keterangan', 'ilike', $term)
                ->orWhere('keycode', 'ilike', $term);
        });
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters === []) {
            return;
        }

        if (array_key_exists('agenda_akademik', $filters)) {
            $this->applyWhereInOrEquals($query, 'agenda_akademik', $filters['agenda_akademik']);
        }

        if (array_key_exists('keterangan', $filters)) {
            $this->applyWhereInOrEquals($query, 'keterangan', $filters['keterangan']);
        }

        if (array_key_exists('ordering', $filters)) {
            $this->applyWhereInOrEquals($query, 'ordering', $filters['ordering']);
        }

        if (array_key_exists('id_kategori_agenda', $filters)) {
            $this->applyWhereInOrEquals($query, 'id_kategori_agenda', $filters['id_kategori_agenda']);
        }

        if (array_key_exists('is_active', $filters)) {
            $this->applyWhereInOrEquals($query, 'is_active', $filters['is_active']);
        }

        if (array_key_exists('keycode', $filters)) {
            $this->applyWhereInOrEquals($query, 'keycode', $filters['keycode']);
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
