<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SecurityEventService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamMfaChallenges;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordResetTokens;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Support\Carbon;
use Laravel\Passport\AuthCode as PassportAuthCode;
use Laravel\Passport\RefreshToken as PassportRefreshToken;
use Laravel\Passport\Token as PassportToken;

final readonly class LockUserAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private SecurityEventService $securityEvents,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(IamUsers $user, ?IamUsers $actor = null, ?string $reason = null): IamUsers
    {
        $before = $this->auditLogger->snapshotModel($user);

        $user = $this->transactions->run(function () use ($user, $reason): IamUsers {
            $this->systemRecords->assertCanUpdate($user, 'user');
            $timestamp = Carbon::now();

            $user->status = 'locked';
            $user->locked_at = $timestamp;
            $user->saveOrFail();

            $this->revokeAuthArtifacts($user, $timestamp);

            return $user->load(['profile', 'roles', 'directPermissions', 'accessScopes']);
        });

        $this->afterCommit('user.locked', $user, $before, [
            'actor_id' => $actor?->getKey(),
            'reason' => $reason,
        ]);

        return $user;
    }

    private function revokeAuthArtifacts(IamUsers $user, Carbon $timestamp): void
    {
        IamSessions::query()
            ->where('id_iam_users', $user->getKey())
            ->whereNull('revoked_at')
            ->update([
                'status' => 'revoked',
                'revoked_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

        IamPasswordResetTokens::query()
            ->where('id_iam_users', $user->getKey())
            ->whereNull('revoked_at')
            ->update([
                'status' => 'revoked',
                'revoked_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

        IamMfaChallenges::query()
            ->where('id_iam_users', $user->getKey())
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

        PassportAuthCode::query()
            ->where('user_id', $user->getPassportIdentifier())
            ->update([
                'revoked' => true,
            ]);

        PassportToken::query()
            ->where('user_id', $user->getPassportIdentifier())
            ->update([
                'revoked' => true,
                'updated_at' => $timestamp,
            ]);

        PassportRefreshToken::query()
            ->whereIn('access_token_id', PassportToken::query()->where('user_id', $user->getPassportIdentifier())->pluck('id'))
            ->update([
                'revoked' => true,
            ]);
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
            metadata: ['reason' => $context['reason'] ?? null],
            summary: 'IAM user locked',
        );
        $this->securityEvents->log(
            eventType: 'account',
            action: $event,
            status: 'success',
            actorId: $context['actor_id'] ?? null,
            entityType: 'iam_user',
            entityId: (string) $user->getKey(),
            metadata: ['reason' => $context['reason'] ?? null],
        );
    }
}
