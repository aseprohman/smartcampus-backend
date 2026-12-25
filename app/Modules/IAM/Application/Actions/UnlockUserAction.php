<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;

final readonly class UnlockUserAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(IamUsers $user, ?IamUsers $actor = null): IamUsers
    {
        $before = $this->auditLogger->snapshotModel($user);

        $user = $this->transactions->run(function () use ($user): IamUsers {
            $this->systemRecords->assertCanUpdate($user, 'user');
            $user->locked_at = null;

            if ($user->status === 'locked') {
                $user->status = 'active';
            }

            $user->saveOrFail();

            return $user->load(['profile', 'roles', 'directPermissions', 'accessScopes']);
        });

        $this->afterCommit('user.unlocked', $user, $before, [
            'actor_id' => $actor?->getKey(),
        ]);

        return $user;
    }

    protected function afterCommit(string $event, IamUsers $user, array $before, array $context = []): void
    {
        $this->cacheService->invalidateUser((string) $user->getKey());
        $this->auditLogger->recordMutation(
            action: $event,
            entity: $user,
            before: $before,
            after: $this->auditLogger->snapshotModel($user),
            context: [
                'actor_id' => $context['actor_id'] ?? null,
                'entity_type' => 'iam_user',
            ],
            summary: 'IAM user unlocked',
        );
    }
}
