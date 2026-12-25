<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;

final readonly class ActivateUserAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(IamUsers $user, ?IamUsers $actor = null): IamUsers
    {
        $user = $this->transactions->run(function () use ($user): IamUsers {
            $this->systemRecords->assertCanUpdate($user, 'user');
            $user->status = 'active';
            $user->locked_at = null;
            $user->saveOrFail();

            return $user->load(['profile', 'roles', 'directPermissions', 'accessScopes']);
        });

        $this->afterCommit('user.activated', $user, [
            'actor_id' => $actor?->getKey(),
        ]);

        return $user;
    }

    protected function afterCommit(string $event, IamUsers $user, array $context = []): void
    {
        $this->cacheService->invalidateUser((string) $user->getKey());
        $this->auditLogger->log(
            action: $event,
            actorId: $context['actor_id'] ?? null,
            entityType: 'iam_user',
            entityId: (string) $user->getKey(),
            after: $user->toArray(),
            summary: 'IAM user activated',
        );
    }
}
