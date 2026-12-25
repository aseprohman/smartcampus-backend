<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class IamRoutesMutationService
{
    private const MODEL_CLASS = IamRoutes::class;
    private const FILLABLE_FIELDS = ['method', 'uri_pattern', 'permission_code', 'notes'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): IamRoutes
    {
        $model = $this->makeModel();

        $this->fill($model, $attributes);

        return $model;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function fill(Model $model, array $attributes): Model
    {
        foreach (self::FILLABLE_FIELDS as $field) {
            if (! array_key_exists($field, $attributes)) {
                continue;
            }

            $model->{$field} = $this->normalizeAttribute($field, $attributes[$field]);
        }

        return $model;
    }

    private function normalizeAttribute(string $column, mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);

        if (in_array($column, ['email', 'username', 'code', 'slug'], true)) {
            return Str::lower($value);
        }

        return $value;
    }

    private function makeModel(): IamRoutes
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}