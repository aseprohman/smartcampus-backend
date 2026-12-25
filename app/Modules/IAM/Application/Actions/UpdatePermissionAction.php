<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\UpdatePermissionData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\IamPermissionMutationService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;

final readonly class UpdatePermissionAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamCacheService $cacheService,
        private IamAuditLoggerService $auditLogger,
        private IamPermissionMutationService $mutations,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(string $permissionId, UpdatePermissionData $data, ?string $actorId = null, ?callable $afterCommit = null): IamPermissions
    {
        $before = null;

        $permission = $this->transactions->run(function () use ($permissionId, $data, $actorId, &$before): IamPermissions {
            $permission = IamPermissions::query()->findOrFail($permissionId);
            $this->systemRecords->assertCanUpdate($permission, 'permission');
            $before = $this->auditLogger->snapshotModel($permission);
            $this->mutations->fillForUpdate($permission, $data);

            $permission->updated_by = $actorId;
            $permission->save();

            return $permission->refresh();
        });

        $this->cacheService->invalidateUsersByPermission((string) $permission->id);

        $this->dispatchHook($afterCommit, [
            'action' => 'iam.permission.updated',
            'entity' => $permission,
            'actor_id' => $actorId,
            'before' => $before,
        ]);

        return $permission;
    }

    private function dispatchHook(?callable $afterCommit, array $payload): void
    {
        $this->auditLogger->recordMutation(
            action: (string) $payload['action'],
            entity: $payload['entity'],
            before: $payload['before'] ?? null,
            after: $this->auditLogger->snapshotModel($payload['entity']),
            context: [
                'actor_id' => $payload['actor_id'] ?? null,
                'entity_type' => 'iam_permission',
            ],
            summary: 'IAM permission updated',
        );

        if ($afterCommit === null) {
            return;
        }

        $afterCommit($payload);
    }
}
