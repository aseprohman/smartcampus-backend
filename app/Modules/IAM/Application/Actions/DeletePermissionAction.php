<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;

final readonly class DeletePermissionAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamCacheService $cacheService,
        private IamAuditLoggerService $auditLogger,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(string $permissionId, ?string $actorId = null, ?callable $afterCommit = null): IamPermissions
    {
        $before = null;

        $permission = $this->transactions->run(function () use ($permissionId, $actorId, &$before): IamPermissions {
            $permission = IamPermissions::query()->findOrFail($permissionId);
            $this->systemRecords->assertCanDelete($permission, 'permission');
            $before = $this->auditLogger->snapshotModel($permission);
            $permission->updated_by = $actorId;
            $permission->deleted_by = $actorId;
            $permission->save();
            $permission->delete();

            return $permission->refresh();
        });

        $this->cacheService->invalidateUsersByPermission((string) $permission->id);

        $this->dispatchHook($afterCommit, [
            'action' => 'iam.permission.deleted',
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
            summary: 'IAM permission deleted',
        );

        if ($afterCommit === null) {
            return;
        }

        $afterCommit($payload);
    }
}
