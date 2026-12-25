<?php

namespace App\Modules\IAM\Infrastructure\Repositories\Concerns;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use MongoDB\BSON\UTCDateTime;
use Throwable;

trait InteractsWithMongoAuditDocuments
{
    /**
     * @param  array<int, string>  $searchableColumns
     * @param  array<int, string>  $filterableColumns
     * @param  array<int, string>  $sortableColumns
     */
    protected function searchMongoCollection(
        string $collection,
        ?string $search,
        array $filters,
        ?string $sortBy,
        string $sortDirection,
        int $page,
        int $perPage,
        array $searchableColumns,
        array $filterableColumns,
        array $sortableColumns,
    ): LengthAwarePaginator {
        $items = $this->loadCollectionDocuments($collection);

        $items = $this->applySearch($items, $search, $searchableColumns);
        $items = $this->applyFilters($items, $filters, $filterableColumns);
        $items = $this->applySort($items, $sortBy, $sortDirection, $sortableColumns);

        $page = max($page, 1);
        $perPage = max($perPage, 1);
        $total = $items->count();
        $offset = ($page - 1) * $perPage;

        return new LengthAwarePaginator(
            $items->slice($offset, $perPage)->values()->all(),
            $total,
            $perPage,
            $page
        );
    }

    /**
     * @return Collection<int, object>
     */
    private function loadCollectionDocuments(string $collection): Collection
    {
        $documents = $this->mongoCollection($collection)->find()->toArray();

        return collect($documents)->map(
            fn (mixed $document): object => $this->normalizeDocument($document)
        );
    }

    /**
     * @param  array<int, string>  $searchableColumns
     * @return Collection<int, object>
     */
    private function applySearch(Collection $items, ?string $search, array $searchableColumns): Collection
    {
        $search = strtolower(trim((string) $search));

        if ($search === '') {
            return $items;
        }

        return $items->filter(function (object $item) use ($search, $searchableColumns): bool {
            foreach ($searchableColumns as $column) {
                $value = strtolower((string) $this->scalarValue(data_get($item, $column)));

                if ($value !== '' && str_contains($value, $search)) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    /**
     * @param  array<int, string>  $filterableColumns
     * @return Collection<int, object>
     */
    private function applyFilters(Collection $items, array $filters, array $filterableColumns): Collection
    {
        foreach (array_intersect_key($filters, array_flip($filterableColumns)) as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $items = $items->filter(function (object $item) use ($column, $value): bool {
                return (string) $this->scalarValue(data_get($item, $column)) === (string) $value;
            })->values();
        }

        foreach ([
            'occurred_from' => ['path' => 'occurred_at', 'operator' => '>='],
            'occurred_until' => ['path' => 'occurred_at', 'operator' => '<='],
            'created_from' => ['path' => 'created_at', 'operator' => '>='],
            'created_until' => ['path' => 'created_at', 'operator' => '<='],
        ] as $filterKey => $config) {
            $value = $filters[$filterKey] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            $items = $items->filter(function (object $item) use ($config, $value): bool {
                return $this->compareDate(data_get($item, $config['path']), (string) $value, $config['operator']);
            })->values();
        }

        return $items;
    }

    /**
     * @param  array<int, string>  $sortableColumns
     * @return Collection<int, object>
     */
    private function applySort(Collection $items, ?string $sortBy, string $sortDirection, array $sortableColumns): Collection
    {
        $sortBy = in_array($sortBy, $sortableColumns, true) ? $sortBy : 'occurred_at';
        $descending = strtolower($sortDirection) !== 'asc';

        return $items->sortBy(
            fn (object $item): string => (string) $this->scalarValue(data_get($item, $sortBy)),
            SORT_NATURAL,
            $descending
        )->values();
    }

    private function mongoCollection(string $name): object
    {
        $connection = DB::connection((string) config('audit.detail_connection', 'mongodb'));

        try {
            return $connection->getDatabase()->selectCollection($name);
        } catch (Throwable) {
        }

        try {
            return $connection->getCollection($name);
        } catch (Throwable) {
        }

        throw new \RuntimeException('MongoDB collection access is not available on the configured audit connection.');
    }

    private function normalizeDocument(mixed $document): object
    {
        $normalized = $this->normalizeValue($document);

        if (is_object($normalized)) {
            return $normalized;
        }

        return (object) (is_array($normalized) ? $normalized : []);
    }

    private function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof UTCDateTime) {
            return $value->toDateTime()->format(DATE_ATOM);
        }

        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => $this->normalizeValue($item), $value);
        }

        if (is_object($value)) {
            $array = json_decode(json_encode($value, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

            return json_decode(
                json_encode($this->normalizeValue($array), JSON_THROW_ON_ERROR),
                false,
                512,
                JSON_THROW_ON_ERROR
            );
        }

        return $value;
    }

    private function scalarValue(mixed $value): string
    {
        if (is_scalar($value) || $value === null) {
            return trim((string) $value);
        }

        return trim((string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function compareDate(mixed $actual, string $expectedDate, string $operator): bool
    {
        $actualTimestamp = strtotime((string) $actual);
        $expectedTimestamp = strtotime($expectedDate);

        if ($actualTimestamp === false || $expectedTimestamp === false) {
            return false;
        }

        $actualDate = date('Y-m-d', $actualTimestamp);
        $expected = date('Y-m-d', $expectedTimestamp);

        return match ($operator) {
            '>=' => $actualDate >= $expected,
            '<=' => $actualDate <= $expected,
            default => false,
        };
    }
}
