<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamMfaChallenges;
use App\Modules\IAM\Infrastructure\Eloquent\IamMfaMethods;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordResetTokens;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Support\Carbon;
use Laravel\Passport\AuthCode as PassportAuthCode;
use Laravel\Passport\RefreshToken as PassportRefreshToken;
use Laravel\Passport\Token as PassportToken;

final readonly class DeleteUserAction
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
            $this->systemRecords->assertCanDelete($user, 'user');
            $timestamp = Carbon::now();

            $this->revokeUserSessions($user, $timestamp);
            $this->revokePasswordResetTokens($user, $timestamp);
            $this->revokeMfaArtifacts($user, $timestamp);
            $this->revokeOAuthArtifacts($user, $timestamp);

            $user->delete();

            return $user;
        });

        $this->afterCommit('user.deleted', $user, $before, [
            'actor_id' => $actor?->getKey(),
        ]);

        return $user;
    }

    private function revokeUserSessions(IamUsers $user, Carbon $timestamp): void
    {
        IamSessions::query()
            ->where('id_iam_users', $user->getKey())
            ->whereNull('revoked_at')
            ->update([
                'status' => 'revoked',
                'revoked_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
    }

    private function revokePasswordResetTokens(IamUsers $user, Carbon $timestamp): void
    {
        IamPasswordResetTokens::query()
            ->where('id_iam_users', $user->getKey())
            ->whereNull('revoked_at')
            ->update([
                'status' => 'revoked',
                'revoked_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
    }

    private function revokeMfaArtifacts(IamUsers $user, Carbon $timestamp): void
    {
        IamMfaChallenges::query()
            ->where('id_iam_users', $user->getKey())
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

        IamMfaMethods::query()
            ->where('id_iam_users', $user->getKey())
            ->whereNull('revoked_at')
            ->update([
                'status' => 'revoked',
                'revoked_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
    }

    private function revokeOAuthArtifacts(IamUsers $user, Carbon $timestamp): void
    {
        $passportUserId = $user->getPassportIdentifier();

        PassportAuthCode::query()
            ->where('user_id', $passportUserId)
            ->update([
                'revoked' => true,
            ]);

        $tokenIds = PassportToken::query()
            ->where('user_id', $passportUserId)
            ->pluck('id');

        PassportRefreshToken::query()
            ->whereIn('access_token_id', $tokenIds)
            ->update([
                'revoked' => true,
            ]);

        PassportToken::query()
            ->where('user_id', $passportUserId)
            ->update([
                'revoked' => true,
                'updated_at' => $timestamp,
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
            summary: 'IAM user deleted',
        );
    }
}
