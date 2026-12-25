<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Application\DTO\CreatePermissionData;
use App\Modules\IAM\Application\DTO\UpdatePermissionData;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;
use Illuminate\Support\Str;

final class IamPermissionMutationService
{
    public function makeFilled(CreatePermissionData $data): IamPermissions
    {
        $permission = new IamPermissions();
        $this->fillForCreate($permission, $data);

        return $permission;
    }

    public function fillForCreate(IamPermissions $permission, CreatePermissionData $data): IamPermissions
    {
        $permission->name = $this->normalizeName($data->name);
        $permission->description = $data->description;
        $permission->module = $this->normalizeNullableString($data->module);
        $permission->category = $this->normalizeNullableString($data->category);
        $permission->status = $data->status ?? 'active';
        $permission->is_assignable = $data->isAssignable ?? true;
        $permission->is_generated = false;
        $permission->metadata = array_merge($data->metadata ?? [], [
            'kind' => 'group',
            'source' => 'manual',
        ]);

        return $permission;
    }

    public function fillForUpdate(IamPermissions $permission, UpdatePermissionData $data): IamPermissions
    {
        if ($data->name !== null) {
            $permission->name = $this->normalizeName($data->name);
        }

        if ($data->description !== null) {
            $permission->description = $data->description;
        }

        if ($data->module !== null) {
            $permission->module = $this->normalizeNullableString($data->module);
        }

        if ($data->category !== null) {
            $permission->category = $this->normalizeNullableString($data->category);
        }

        if ($data->status !== null) {
            $permission->status = $data->status;
        }

        if ($data->isAssignable !== null) {
            $permission->is_assignable = $data->isAssignable;
        }

        if ($data->metadata !== null) {
            $permission->metadata = array_merge($permission->metadata ?? [], $data->metadata, [
                'kind' => 'group',
            ]);
        }

        return $permission;
    }

    private function normalizeName(string $value): string
    {
        return trim($value);
    }

    private function normalizeNullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : Str::lower($value);
    }
}
