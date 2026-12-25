<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\UpdateRoleData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\IamRoleMutationService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;

final readonly class UpdateRoleAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamRoleMutationService $service,
        private IamCacheService $cacheService,
        private IamAuditLoggerService $auditLogger,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(
        string $roleId,
        UpdateRoleData $data,
        ?string $actorId = null,
        ?callable $afterCommit = null,
        bool $allowProtectedSystemRecord = false,
    ): IamRoles {
        $before = null;

        $role = $this->transactions->run(
            function () use ($roleId, $data, $actorId, $allowProtectedSystemRecord, &$before): IamRoles {
                $role = IamRoles::query()->findOrFail($roleId);
                $this->systemRecords->assertCanUpdate($role, 'role', $allowProtectedSystemRecord);
                $before = $this->auditLogger->snapshotModel($role);
                $this->service->fillForUpdate($role, $data);
                $role->updated_by = $actorId;
                $role->saveOrFail();

                return $role->refresh();
            }
        );

        $this->cacheService->invalidateRolePermissions((string) $role->id);

        $this->dispatchHook($afterCommit, [
            'action' => 'iam.role.updated',
            'entity' => $role,
            'actor_id' => $actorId,
            'before' => $before,
        ]);

        return $role;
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
                'entity_type' => 'iam_role',
            ],
            summary: 'IAM role updated',
        );

        if ($afterCommit === null) {
            return;
        }

        $afterCommit($payload);
    }
}
