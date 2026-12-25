<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\CreatePermissionData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\IamPermissionMutationService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPermissions;

final readonly class CreatePermissionAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamCacheService $cacheService,
        private IamAuditLoggerService $auditLogger,
        private IamPermissionMutationService $mutations,
    ) {}

    public function execute(CreatePermissionData $data, ?string $actorId = null, ?callable $afterCommit = null): IamPermissions
    {
        $permission = $this->transactions->run(function () use ($data, $actorId): IamPermissions {
            $permission = $this->mutations->makeFilled($data);
            $permission->created_by = $actorId;
            $permission->updated_by = $actorId;
            $permission->save();

            return $permission->refresh();
        });

        $this->dispatchHook($afterCommit, [
            'action' => 'iam.permission.created',
            'entity' => $permission,
            'actor_id' => $actorId,
            'changes' => [
                'name' => $permission->name,
            ],
        ]);

        return $permission;
    }

    private function dispatchHook(?callable $afterCommit, array $payload): void
    {
        $this->auditLogger->log(
            action: (string) $payload['action'],
            actorId: $payload['actor_id'] ?? null,
            entityType: 'iam_permission',
            entityId: (string) $payload['entity']->getKey(),
            after: $payload['entity']->toArray(),
            metadata: $payload['changes'] ?? [],
            summary: 'IAM permission created',
        );

        if ($afterCommit === null) {
            return;
        }

        $afterCommit($payload);
    }
}
