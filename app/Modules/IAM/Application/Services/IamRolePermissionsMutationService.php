<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use Illuminate\Database\Eloquent\Model;

final class IamRolePermissionsMutationService
{
    private const MODEL_CLASS = IamRolePermissions::class;
    private const FILLABLE_FIELDS = ['id_iam_roles', 'id_iam_permissions'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): IamRolePermissions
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

            $model->{$field} = $attributes[$field];
        }

        return $model;
    }

    private function makeModel(): IamRolePermissions
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}
