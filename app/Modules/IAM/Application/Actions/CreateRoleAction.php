<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\CreateRoleData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\IamRoleMutationService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;

final readonly class CreateRoleAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamRoleMutationService $service,
        private IamCacheService $cacheService,
        private IamAuditLoggerService $auditLogger,
    ) {}

    public function execute(CreateRoleData $data, ?string $actorId = null, ?callable $afterCommit = null): IamRoles
    {
        $role = $this->transactions->run(function () use ($data, $actorId): IamRoles {
            $role = $this->service->makeFilled($data);
            $role->created_by = $actorId;
            $role->updated_by = $actorId;
            $role->saveOrFail();

            return $role->refresh();
        });

        $this->cacheService->invalidateRole((string) $role->id);

        $this->dispatchHook($afterCommit, [
            'action' => 'iam.role.created',
            'entity' => $role,
            'actor_id' => $actorId,
            'changes' => [
                'code' => $role->code,
                'name' => $role->name,
            ],
        ]);

        return $role;
    }

    private function dispatchHook(?callable $afterCommit, array $payload): void
    {
        $this->auditLogger->log(
            action: (string) $payload['action'],
            actorId: $payload['actor_id'] ?? null,
            entityType: 'iam_role',
            entityId: (string) $payload['entity']->getKey(),
            after: $payload['entity']->toArray(),
            metadata: $payload['changes'] ?? [],
            summary: 'IAM role created',
        );

        if ($afterCommit === null) {
            return;
        }

        $afterCommit($payload);
    }
}
