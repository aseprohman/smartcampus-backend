<?php

namespace App\Core\Application\Support\EloquentQuery;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Relation;

final class EloquentRelationSortApplier
{
    /**
     * @param array<string, string> $sortableMap
     * @param array<string, string> $defaultSort
     */
    public function apply(Builder $query, mixed $sort, array $sortableMap, array $defaultSort = []): void
    {
        $normalizedSort = $this->normalizeSort($sort);

        if ($normalizedSort === []) {
            $normalizedSort = $defaultSort;
        }

        foreach ($normalizedSort as $column => $direction) {
            if (! array_key_exists($column, $sortableMap)) {
                continue;
            }

            $sortColumn = $this->resolveSortColumn($query, $sortableMap[$column]);

            if ($sortColumn === null) {
                continue;
            }

            $query->orderBy($sortColumn, $this->normalizeDirection($direction));
        }
    }

    /**
     * @return array<string, string>
     */
    public function normalizeSort(mixed $sort): array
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

    public function resolveSortColumn(Builder $query, string $sortTarget): ?string
    {
        if (! str_contains($sortTarget, '.')) {
            return $query->getModel()->qualifyColumn($sortTarget);
        }

        $segments = explode('.', $sortTarget);
        $field = array_pop($segments);

        if ($segments === [] || ! is_string($field) || $field === '') {
            return null;
        }

        $query->select($query->getModel()->qualifyColumn('*'));

        $currentModel = $query->getModel();
        $currentAlias = $currentModel->getTable();
        $path = [];

        foreach ($segments as $relationName) {
            $path[] = $relationName;
            $relation = $this->resolveRelation($currentModel, $relationName);

            if (! $relation instanceof BelongsTo && ! $relation instanceof HasOne) {
                return null;
            }

            $joinAlias = $this->buildJoinAlias($path);
            $this->ensureRelationJoin($query, $relation, $currentAlias, $joinAlias);

            $currentModel = $relation->getRelated();
            $currentAlias = $joinAlias;
        }

        return $currentAlias . '.' . $field;
    }

    public function normalizeDirection(mixed $direction): string
    {
        return strtolower((string) $direction) === 'desc' ? 'desc' : 'asc';
    }

    private function resolveRelation(Model $model, string $relationName): ?Relation
    {
        if (! method_exists($model, $relationName)) {
            return null;
        }

        $relation = $model->{$relationName}();

        return $relation instanceof Relation ? $relation : null;
    }

    private function ensureRelationJoin(Builder $query, Relation $relation, string $parentAlias, string $joinAlias): void
    {
        if ($this->hasJoinAlias($query, $joinAlias)) {
            return;
        }

        $relatedTable = $relation->getRelated()->getTable() . ' as ' . $joinAlias;

        if ($relation instanceof BelongsTo) {
            $query->leftJoin(
                $relatedTable,
                $parentAlias . '.' . $relation->getForeignKeyName(),
                '=',
                $joinAlias . '.' . $relation->getOwnerKeyName(),
            );

            return;
        }

        if ($relation instanceof HasOne) {
            $query->leftJoin(
                $relatedTable,
                $joinAlias . '.' . $relation->getForeignKeyName(),
                '=',
                $parentAlias . '.' . $relation->getLocalKeyName(),
            );
        }
    }

    private function hasJoinAlias(Builder $query, string $joinAlias): bool
    {
        foreach ($query->getQuery()->joins ?? [] as $join) {
            if ($join->table === $joinAlias || $join->table === $joinAlias . ' as ' . $joinAlias) {
                return true;
            }

            if (is_string($join->table) && str_ends_with($join->table, ' as ' . $joinAlias)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, string> $path
     */
    private function buildJoinAlias(array $path): string
    {
        return 'sort__' . implode('__', $path);
    }
}
