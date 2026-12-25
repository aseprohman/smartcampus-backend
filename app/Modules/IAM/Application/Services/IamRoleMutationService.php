<?php

namespace App\Modules\IAM\Application\Services;

use App\Modules\IAM\Application\DTO\CreateRoleData;
use App\Modules\IAM\Application\DTO\UpdateRoleData;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use Illuminate\Support\Str;

final class IamRoleMutationService
{
    public function makeFilled(CreateRoleData $data): IamRoles
    {
        $role = new IamRoles;
        $this->fillForCreate($role, $data);

        return $role;
    }

    public function fillForCreate(IamRoles $role, CreateRoleData $data): IamRoles
    {
        $role->code = $this->normalizeCode($data->code);
        $role->name = $this->normalizeName($data->name);
        $role->description = $this->normalizeNullableString($data->description);
        $role->status = $data->status ?? 'active';
        $role->is_assignable = $data->isAssignable ?? true;
        $role->is_lock = $data->isLock ?? false;
        $role->metadata = $data->metadata;

        return $role;
    }

    public function fillForUpdate(IamRoles $role, UpdateRoleData $data): IamRoles
    {
        if ($data->code !== null) {
            $role->code = $this->normalizeCode($data->code);
        }

        if ($data->name !== null) {
            $role->name = $this->normalizeName($data->name);
        }

        if ($data->description !== null) {
            $role->description = $this->normalizeNullableString($data->description);
        }

        if ($data->status !== null) {
            $role->status = $data->status;
        }

        if ($data->isAssignable !== null) {
            $role->is_assignable = $data->isAssignable;
        }

        if ($data->isLock !== null) {
            $role->is_lock = $data->isLock;
        }

        if ($data->isSystem !== null) {
            $role->is_system = $data->isSystem;
        }

        if ($data->metadata !== null) {
            $role->metadata = $data->metadata;
        }

        return $role;
    }

    private function normalizeCode(string $code): string
    {
        return Str::lower(trim($code));
    }

    private function normalizeName(string $name): string
    {
        return trim($name);
    }

    private function normalizeNullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
