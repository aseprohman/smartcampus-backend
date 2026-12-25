<?php

namespace App\Core\Application\Support\EloquentQuery;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Relation;

final class EloquentCriteriaSearchApplier
{
    /**
     * @param array<int, string> $textSearchColumns
     * @param array<int, string> $filterableColumns
     * @param array<string, mixed> $filters
     * @param array<string, array{target:string, mode?:string}|string> $searchableMap
     */
    public function apply(
        Builder $query,
        mixed $search,
        array $filters,
        array $filterableColumns,
        array $textSearchColumns = [],
        array $searchableMap = [],
    ): void {
        $search = trim((string) $search);
        $searchableMap = $this->normalizeSearchableMap($searchableMap);

        $searchTargets = array_values(array_filter(
            $this->searchTargets($textSearchColumns, $searchableMap),
            fn (array $definition): bool => $this->isSupportedTarget($query->getModel(), $definition['target'])
        ));

        if ($search !== '' && $searchTargets !== []) {
            $term = '%' . $search . '%';
            $operator = $this->textSearchOperator($query);

            $query->where(function (Builder $builder) use ($operator, $term, $searchTargets): void {
                foreach ($searchTargets as $index => $definition) {
                    $this->applyTargetTextSearch(
                        $builder,
                        $definition['target'],
                        $operator,
                        $term,
                        $index > 0,
                    );
                }
            });
        }

        foreach ($filters as $column => $value) {
            $catalogDefinition = $searchableMap[$column] ?? null;
            $isFilterableColumn = in_array($column, $filterableColumns, true);

            if (! $isFilterableColumn && $catalogDefinition === null) {
                continue;
            }

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            if ($catalogDefinition !== null) {
                $this->applyCatalogFilter($query, $catalogDefinition, $value);
                continue;
            }

            if (is_array($value) && array_key_exists('search', $value)) {
                $searchValue = $this->normalizeScalarValue($value['search']);

                if ($searchValue === null || $searchValue === '' || $searchValue === []) {
                    continue;
                }

                if (in_array($column, $textSearchColumns, true)) {
                    $query->where(
                        $column,
                        $this->textSearchOperator($query),
                        '%' . trim((string) $searchValue) . '%'
                    );
                    continue;
                }

                $query->where($column, $searchValue);
                continue;
            }

            if (is_array($value) && (array_key_exists('from', $value) || array_key_exists('to', $value))) {
                $from = $this->normalizeScalarValue($value['from'] ?? null);
                $to = $this->normalizeScalarValue($value['to'] ?? null);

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
                $values = array_values(array_filter(
                    array_map([$this, 'normalizeScalarValue'], $value),
                    static fn (mixed $item): bool => $item !== null && $item !== ''
                ));

                if ($values !== []) {
                    $query->whereIn($column, $values);
                }

                continue;
            }

            $query->where($column, $value);
        }
    }

    private function normalizeScalarValue(mixed $value): mixed
    {
        return match ($value) {
            true => 1,
            false => 0,
            default => $value,
        };
    }

    /**
     * @param array<string, array{target:string, mode?:string}|string> $searchableMap
     * @return array<string, array{target:string, mode:string}>
     */
    private function normalizeSearchableMap(array $searchableMap): array
    {
        $normalized = [];

        foreach ($searchableMap as $alias => $definition) {
            if (is_string($definition)) {
                $target = trim($definition);
                $mode = 'text';
            } else {
                $target = trim((string) ($definition['target'] ?? ''));
                $mode = strtolower(trim((string) ($definition['mode'] ?? 'text')));
            }

            if ($target === '') {
                continue;
            }

            $normalized[(string) $alias] = [
                'target' => $target,
                'mode' => in_array($mode, ['text', 'exact'], true) ? $mode : 'text',
            ];
        }

        return $normalized;
    }

    /**
     * @param array<int, string> $textSearchColumns
     * @param array<string, array{target:string, mode:string}> $searchableMap
     * @return array<int, array{target:string, mode:string}>
     */
    private function searchTargets(array $textSearchColumns, array $searchableMap): array
    {
        $targets = [];

        foreach ($textSearchColumns as $column) {
            $targets[] = [
                'target' => $column,
                'mode' => 'text',
            ];
        }

        foreach ($searchableMap as $definition) {
            if ($definition['mode'] !== 'text') {
                continue;
            }

            $alreadyIncluded = false;

            foreach ($targets as $target) {
                if ($target['target'] === $definition['target']) {
                    $alreadyIncluded = true;
                    break;
                }
            }

            if (! $alreadyIncluded) {
                $targets[] = $definition;
            }
        }

        return $targets;
    }

    /**
     * @param array{target:string, mode:string} $definition
     */
    private function applyCatalogFilter(Builder $query, array $definition, mixed $value): void
    {
        if (is_array($value) && array_key_exists('search', $value)) {
            $searchValue = $this->normalizeScalarValue($value['search']);

            if ($searchValue === null || $searchValue === '' || $searchValue === []) {
                return;
            }

            if ($definition['mode'] === 'text') {
                $this->applyTargetTextConstraint(
                    $query,
                    $definition['target'],
                    '%' . trim((string) $searchValue) . '%'
                );

                return;
            }

            $this->applyTargetExactConstraint($query, $definition['target'], $searchValue);

            return;
        }

        if (is_array($value) && (array_key_exists('from', $value) || array_key_exists('to', $value))) {
            $this->applyTargetRangeConstraint($query, $definition['target'], $value);

            return;
        }

        if (is_array($value)) {
            $this->applyTargetWhereInConstraint($query, $definition['target'], $value);

            return;
        }

        if ($definition['mode'] === 'text') {
            $normalized = $this->normalizeScalarValue($value);

            if ($normalized === null || $normalized === '') {
                return;
            }

            $this->applyTargetTextConstraint($query, $definition['target'], '%' . trim((string) $normalized) . '%');

            return;
        }

        $this->applyTargetExactConstraint($query, $definition['target'], $this->normalizeScalarValue($value));
    }

    private function applyTargetTextSearch(
        Builder $query,
        string $target,
        string $operator,
        string $term,
        bool $useOrWhere,
    ): void {
        [$relationPath, $column] = $this->splitRelationTarget($target);

        if ($relationPath === null || $column === null) {
            return;
        }

        if ($relationPath === '') {
            if ($useOrWhere) {
                $query->orWhere($column, $operator, $term);
                return;
            }

            $query->where($column, $operator, $term);
            return;
        }

        if (! $this->isSupportedRelationPath($query->getModel(), $relationPath)) {
            return;
        }

        $method = $useOrWhere ? 'orWhereHas' : 'whereHas';

        $query->{$method}($relationPath, function (Builder $relationQuery) use ($column, $operator, $term): void {
            $relationQuery->where($column, $operator, $term);
        });
    }

    private function applyTargetTextConstraint(Builder $query, string $target, string $term): void
    {
        $this->applyTargetOperatorConstraint(
            $query,
            $target,
            $this->textSearchOperator($query),
            $term,
        );
    }

    private function applyTargetExactConstraint(Builder $query, string $target, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $this->applyTargetOperatorConstraint($query, $target, '=', $value);
    }

    private function applyTargetOperatorConstraint(Builder $query, string $target, string $operator, mixed $value): void
    {
        [$relationPath, $column] = $this->splitRelationTarget($target);

        if ($relationPath === null || $column === null) {
            return;
        }

        if ($relationPath === '') {
            $query->where($column, $operator, $value);
            return;
        }

        if (! $this->isSupportedRelationPath($query->getModel(), $relationPath)) {
            return;
        }

        $query->whereHas($relationPath, function (Builder $relationQuery) use ($column, $operator, $value): void {
            $relationQuery->where($column, $operator, $value);
        });
    }

    /**
     * @param array<string, mixed> $value
     */
    private function applyTargetRangeConstraint(Builder $query, string $target, array $value): void
    {
        $from = $this->normalizeScalarValue($value['from'] ?? null);
        $to = $this->normalizeScalarValue($value['to'] ?? null);

        if (($from === null || $from === '') && ($to === null || $to === '')) {
            return;
        }

        if ($from !== null && $from !== '' && $to !== null && $to !== '') {
            [$relationPath, $column] = $this->splitRelationTarget($target);

            if ($relationPath === null || $column === null) {
                return;
            }

            if ($relationPath === '') {
                $query->whereBetween($column, [$from, $to]);
                return;
            }

            if (! $this->isSupportedRelationPath($query->getModel(), $relationPath)) {
                return;
            }

            $query->whereHas($relationPath, function (Builder $relationQuery) use ($column, $from, $to): void {
                $relationQuery->whereBetween($column, [$from, $to]);
            });

            return;
        }

        if ($from !== null && $from !== '') {
            $this->applyTargetOperatorConstraint($query, $target, '>=', $from);
        }

        if ($to !== null && $to !== '') {
            $this->applyTargetOperatorConstraint($query, $target, '<=', $to);
        }
    }

    /**
     * @param array<int|string, mixed> $value
     */
    private function applyTargetWhereInConstraint(Builder $query, string $target, array $value): void
    {
        $values = array_values(array_filter(
            array_map([$this, 'normalizeScalarValue'], $value),
            static fn (mixed $item): bool => $item !== null && $item !== ''
        ));

        if ($values === []) {
            return;
        }

        [$relationPath, $column] = $this->splitRelationTarget($target);

        if ($relationPath === null || $column === null) {
            return;
        }

        if ($relationPath === '') {
            $query->whereIn($column, $values);
            return;
        }

        if (! $this->isSupportedRelationPath($query->getModel(), $relationPath)) {
            return;
        }

        $query->whereHas($relationPath, function (Builder $relationQuery) use ($column, $values): void {
            $relationQuery->whereIn($column, $values);
        });
    }

    /**
     * @return array{0:?string, 1:?string}
     */
    private function splitRelationTarget(string $target): array
    {
        $target = trim($target);

        if ($target === '') {
            return [null, null];
        }

        $segments = array_values(array_filter(explode('.', $target), static fn (string $segment): bool => $segment !== ''));

        if ($segments === []) {
            return [null, null];
        }

        if (count($segments) === 1) {
            return ['', $segments[0]];
        }

        $column = array_pop($segments);

        return [implode('.', $segments), $column];
    }

    private function isSupportedRelationPath(Model $model, string $relationPath): bool
    {
        $currentModel = $model;

        foreach (explode('.', $relationPath) as $segment) {
            if ($segment === '' || ! method_exists($currentModel, $segment)) {
                return false;
            }

            $relation = $currentModel->{$segment}();

            if (! $relation instanceof Relation || (! $relation instanceof BelongsTo && ! $relation instanceof HasOne && ! $relation instanceof HasMany)) {
                return false;
            }

            $currentModel = $relation->getRelated();
        }

        return true;
    }

    private function isSupportedTarget(Model $model, string $target): bool
    {
        [$relationPath, $column] = $this->splitRelationTarget($target);

        if ($relationPath === null || $column === null) {
            return false;
        }

        if ($relationPath === '') {
            return true;
        }

        return $this->isSupportedRelationPath($model, $relationPath);
    }

    private function textSearchOperator(Builder $query): string
    {
        return $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
    }
}
