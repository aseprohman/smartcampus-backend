<?php

namespace App\Modules\IAM\Infrastructure\Eloquent\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final class PermissionBuilder extends Builder
{
    public function where($column, $operator = null, $value = null, $boolean = 'and'): static
    {
        if ($column instanceof \Closure) {
            return parent::where($column, $operator, $value, $boolean);
        }

        if ($column === 'code') {
            if (func_num_args() === 2) {
                $value = $operator;
                $operator = '=';
            }

            return $this->whereCodeComparison((string) $operator, $value, $boolean);
        }

        return parent::where($column, $operator, $value, $boolean);
    }

    public function whereIn($column, $values, $boolean = 'and', $not = false): static
    {
        if ($column === 'code') {
            $codes = collect($values)
                ->map(static fn (mixed $value): string => Str::lower(trim((string) $value)))
                ->filter(static fn (string $value): bool => $value !== '')
                ->values()
                ->all();

            $matchingIds = $this->matchingIds(
                static fn (mixed $permission): bool => in_array(Str::lower(trim((string) $permission->code)), $codes, true)
            );

            return parent::whereIn($this->getModel()->qualifyColumn($this->getModel()->getKeyName()), $matchingIds === [] ? [0] : $matchingIds, $boolean, $not);
        }

        return parent::whereIn($column, $values, $boolean, $not);
    }

    public function orderBy($column, $direction = 'asc'): static
    {
        if ($column === 'code') {
            $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

            return parent::orderByRaw(sprintf(
                '(select sm.module from system_modules sm where sm.id = %s.id_system_modules limit 1) %s',
                $this->getModel()->getTable(),
                $direction
            ))->orderByRaw(sprintf(
                '(select sf.features_folder from system_features sf where sf.id = %s.id_system_features limit 1) %s',
                $this->getModel()->getTable(),
                $direction
            ))->orderBy('name', $direction);
        }

        return parent::orderBy($column, $direction);
    }

    private function whereCodeComparison(string $operator, mixed $value, string $boolean): static
    {
        $normalized = Str::lower(trim((string) $value));
        $matchingIds = $this->matchingIds(function (mixed $permission) use ($operator, $normalized): bool {
            $code = Str::lower(trim((string) $permission->code));

            return match ($operator) {
                '=', '==' => $code === $normalized,
                '!=', '<>' => $code !== $normalized,
                'like', 'ilike' => Str::contains($code, str_replace('%', '', $normalized)),
                default => $code === $normalized,
            };
        });

        return parent::whereIn(
            $this->getModel()->qualifyColumn($this->getModel()->getKeyName()),
            $matchingIds === [] ? [0] : $matchingIds,
            $boolean
        );
    }

    /**
     * @return array<int, int|string>
     */
    private function matchingIds(callable $predicate): array
    {
        return (clone $this)
            ->with('routePermissions')
            ->get()
            ->filter($predicate)
            ->pluck($this->getModel()->getKeyName())
            ->values()
            ->all();
    }
}
