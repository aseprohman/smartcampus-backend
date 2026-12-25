<?php

namespace App\Modules\IAM\Infrastructure\Repositories;

use App\Modules\IAM\Domain\Contracts\IamRoutesRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EloquentIamRoutesRepository implements IamRoutesRepositoryInterface
{
    private const DEFAULT_SORT = ['id' => 'desc'];

    private const FILTERABLE_COLUMNS = [
        'method',
        'uri_pattern',
        'permission_code',
        'id_system_features',
        'notes',
    ];

    private const TEXT_SEARCH_COLUMNS = [
        'method',
        'uri_pattern',
        'permission_code',
        'notes',
    ];

    private const ALLOWED_SORTS = [
        'id' => 'id',
        'method' => 'method',
        'uri_pattern' => 'uri_pattern',
        'permission_code' => 'permission_code',
        'id_system_features' => 'id_system_features',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'notes' => 'notes',
    ];

    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator
    {
        $query = IamRoutes::query();

        $this->applySearch(
            $query,
            Arr::get($criteria, 'search'),
            (array) Arr::get($criteria, 'filters', []),
        );
        $this->applySort($query, Arr::get($criteria, 'sort'));

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    private function applySearch(Builder $query, mixed $search, array $filters = []): void
    {
        $search = trim((string) $search);

        if ($search !== '') {
            $term = '%' . $search . '%';

            $query->where(function (Builder $builder) use ($term): void {
            $builder
                ->where('method', 'ilike', $term)
                ->orWhere('uri_pattern', 'ilike', $term)
                ->orWhere('permission_code', 'ilike', $term)
                ->orWhere('notes', 'ilike', $term);
            });
        }

        foreach ($filters as $column => $value) {
            if (! in_array($column, self::FILTERABLE_COLUMNS, true) || $value === null || $value === '' || $value === []) {
                continue;
            }

            if (is_array($value) && array_key_exists('search', $value)) {
                $searchValue = $value['search'];

                if ($searchValue === null || $searchValue === '' || $searchValue === []) {
                    continue;
                }

                if (in_array($column, self::TEXT_SEARCH_COLUMNS, true)) {
                    $query->where($column, 'ilike', '%' . trim((string) $searchValue) . '%');
                    continue;
                }

                $query->where($column, $searchValue);
                continue;
            }

            if (is_array($value) && (array_key_exists('from', $value) || array_key_exists('to', $value))) {
                $from = $value['from'] ?? null;
                $to = $value['to'] ?? null;

                if ($from !== null && $from !== '' && $to !== null && $to !== '') {
                    $query->whereBetween($column, [$from, $to]);
                    continue;
                }

                if ($from !== null && $from !== '') {
                    $query->where($column, '>=', $from);
                }

                if ($to !== null && $to !== '') {
                    $query->where($column, '<=', $to);
                }

                continue;
            }

            if (is_array($value)) {
                $values = array_values(array_filter($value, static fn ($item): bool => $item !== null && $item !== ''));

                if ($values !== []) {
                    $query->whereIn($column, $values);
                }

                continue;
            }

            $query->where($column, $value);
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
