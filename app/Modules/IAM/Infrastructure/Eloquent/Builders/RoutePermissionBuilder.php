<?php

namespace App\Modules\IAM\Infrastructure\Eloquent\Builders;

use Illuminate\Database\Eloquent\Builder;

final class RoutePermissionBuilder extends Builder
{
    public function where($column, $operator = null, $value = null, $boolean = 'and'): static
    {
        if ($column instanceof \Closure) {
            return parent::where($column, $operator, $value, $boolean);
        }

        if (in_array($column, ['method', 'uri_pattern', 'route_name', 'module'], true)) {
            if (func_num_args() === 2) {
                $value = $operator;
                $operator = '=';
            }

            return $this->whereHas('route', function (Builder $query) use ($column, $operator, $value): void {
                $query->where($column, $operator, $value);
            }, '>=', 1, $boolean);
        }

        return parent::where($column, $operator, $value, $boolean);
    }

    public function whereIn($column, $values, $boolean = 'and', $not = false): static
    {
        if (in_array($column, ['method', 'uri_pattern', 'route_name', 'module'], true)) {
            return $this->whereHas('route', function (Builder $query) use ($column, $values, $not): void {
                $not ? $query->whereNotIn($column, $values) : $query->whereIn($column, $values);
            }, '>=', 1, $boolean);
        }

        return parent::whereIn($column, $values, $boolean, $not);
    }
}
