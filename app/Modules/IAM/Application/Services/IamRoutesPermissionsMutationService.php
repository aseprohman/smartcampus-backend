<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class IamRoutesPermissionsMutationService
{
    private const MODEL_CLASS = IamRoutesPermissions::class;
    private const FILLABLE_FIELDS = ['id_iam_routes', 'id_iam_permissions'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): IamRoutesPermissions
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

    private function makeModel(): IamRoutesPermissions
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}