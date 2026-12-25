<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Application\Exceptions\ApiException;
use Illuminate\Support\Str;

final class SystemRecordGuardService
{
    public function assertCanUpdate(
        object $model,
        string $resourceName,
        bool $allowProtectedSystemRecord = false,
    ): void {
        if ($this->isLocked($model)) {
            throw $this->lockedRecordException($resourceName, 'updated');
        }

        if (! $allowProtectedSystemRecord && $this->isProtectedSystemRecord($model)) {
            throw $this->protectedRecordException($resourceName, 'updated');
        }
    }

    public function assertCanDelete(object $model, string $resourceName): void
    {
        if ($this->isLocked($model)) {
            throw $this->lockedRecordException($resourceName, 'deleted');
        }

        if ($this->isProtectedSystemRecord($model)) {
            throw $this->protectedRecordException($resourceName, 'deleted');
        }
    }

    public function assertCanAssign(object $model, string $resourceName): void
    {
        if ($this->isProtectedSystemRecord($model)) {
            throw $this->protectedRecordException($resourceName, 'assigned');
        }

        if (! $this->isAssignable($model)) {
            throw new ApiException(
                sprintf('This %s is not assignable.', $this->humanize($resourceName)),
                422,
                $this->code($resourceName.'_not_assignable')
            );
        }
    }

    public function assertNotLocked(object $model, string $resourceName): void
    {
        if ($this->isLocked($model)) {
            throw $this->lockedRecordException($resourceName, 'modified');
        }
    }

    public function assertCanUseRoleForUserAssignment(object $model): void
    {
        // Only an explicit false value makes a role unavailable. This keeps
        // legacy records without the column assignable while the migration is
        // being rolled out.
        if (data_get($model, 'is_assignable') === false) {
            throw new ApiException(
                'This role is not assignable.',
                422,
                $this->code('role_not_assignable')
            );
        }
    }

    private function isProtectedSystemRecord(object $model): bool
    {
        if (method_exists($model, 'isSystemRecord')) {
            return (bool) $model->isSystemRecord();
        }

        return (bool) data_get($model, 'is_system', false);
    }

    private function isLocked(object $model): bool
    {
        if (method_exists($model, 'isLocked')) {
            return (bool) $model->isLocked();
        }

        return data_get($model, 'is_lock') === true;
    }

    private function isAssignable(object $model): bool
    {
        if (method_exists($model, 'isAssignable')) {
            return (bool) $model->isAssignable();
        }

        $value = data_get($model, 'is_assignable');

        return $value === null || $value === true;
    }

    private function protectedRecordException(string $resourceName, string $action): ApiException
    {
        return new ApiException(
            sprintf('System %s cannot be %s.', $this->humanize($resourceName), $action),
            422,
            $this->code('system_'.$resourceName.'_protected')
        );
    }

    private function lockedRecordException(string $resourceName, string $action): ApiException
    {
        return new ApiException(
            sprintf('Locked %s cannot be %s.', $this->humanize($resourceName), $action),
            422,
            $this->code($resourceName.'_locked')
        );
    }

    private function code(string $value): string
    {
        return Str::of($value)->snake()->upper()->toString();
    }

    private function humanize(string $resourceName): string
    {
        return Str::of($resourceName)->snake()->replace('_', ' ')->toString();
    }
}
