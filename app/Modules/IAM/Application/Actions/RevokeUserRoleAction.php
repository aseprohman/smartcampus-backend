<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserRoles;

final readonly class RevokeUserRoleAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(IamUsers $user, string $roleId, ?IamUsers $actor = null): IamUsers
    {
        $before = $this->snapshot($user);

        $user = $this->transactions->run(function () use ($user, $roleId): IamUsers {
            $this->systemRecords->assertCanAssign($user, 'user');
            IamUserRoles::query()
                ->where('id_iam_users', $user->getKey())
                ->where('id_iam_roles', $roleId)
                ->delete();

            return $user->load(['profile', 'roles', 'directPermissions', 'accessScopes']);
        });

        $this->afterCommit('user.role.revoked', $user, $before, [
            'actor_id' => $actor?->getKey(),
            'role_id' => $roleId,
        ]);

        return $user;
    }

    protected function afterCommit(string $event, IamUsers $user, array $before, array $context = []): void
    {
        $this->cacheService->invalidateUser((string) $user->getKey());
        $this->auditLogger->recordMutation(
            action: $event,
            entity: $user,
            before: ['roles' => $before],
            after: ['roles' => $this->snapshot($user)],
            context: [
                'actor_id' => $context['actor_id'] ?? null,
                'entity_type' => 'iam_user',
            ],
            metadata: ['role_id' => $context['role_id'] ?? null],
            summary: 'IAM user role revoked',
        );
    }

    /**
     * @return array<int, array{id: string, code: string, name: string}>
     */
    private function snapshot(IamUsers $user): array
    {
        return $user->loadMissing(['roles'])->roles
            ->map(static fn (IamRoles $role): array => [
                'id' => (string) $role->getKey(),
                'code' => (string) $role->code,
                'name' => (string) $role->name,
            ])
            ->values()
            ->all();
    }
}
