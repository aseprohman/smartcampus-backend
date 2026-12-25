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
use Illuminate\Support\Str;
use Laravel\Passport\AuthCode as PassportAuthCode;
use Laravel\Passport\RefreshToken as PassportRefreshToken;
use Laravel\Passport\Token as PassportToken;

final readonly class ForcePasswordResetAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private SecurityEventService $securityEvents,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
    ) {}

    /**
     * @return array{
     *     user: User,
     *     token: string,
     *     expires_at: Carbon
     * }
     */
    public function execute(IamUsers $user, ?IamUsers $actor = null, int $ttlMinutes = 1440): array
    {
        $before = $this->auditLogger->snapshotModel($user);

        $result = $this->transactions->run(function () use ($user, $actor, $ttlMinutes): array {
            $this->systemRecords->assertCanUpdate($user, 'user');
            $timestamp = Carbon::now();
            $expiresAt = $timestamp->copy()->addMinutes(max($ttlMinutes, 1));
            $token = Str::random(64);

            $this->revokeAuthArtifacts($user, $timestamp);

            $resetToken = new IamPasswordResetTokens();
            $resetToken->id_iam_users = $user->getKey();
            $resetToken->token_hash = hash('sha256', $token);
            $resetToken->status = 'pending';
            $resetToken->requested_at = $timestamp;
            $resetToken->expires_at = $expiresAt;
            $resetToken->metadata = [
                'reason' => 'forced_reset',
                'actor_id' => $actor?->getKey(),
            ];
            $resetToken->saveOrFail();

            $user->must_change_password = true;
            $user->saveOrFail();

            return [
                'user' => $user->refresh()->load(['profile', 'roles', 'directPermissions', 'accessScopes']),
                'token' => $token,
                'expires_at' => $expiresAt,
            ];
        });

        $this->cacheService->invalidateUser((string) $result['user']->getKey());
        $this->auditLogger->recordMutation(
            action: 'user.password_reset.forced',
            entity: $result['user'],
            before: $before,
            after: $this->auditLogger->snapshotModel($result['user']),
            context: [
                'actor_id' => $actor?->getKey(),
                'entity_type' => 'iam_user',
            ],
            metadata: ['expires_at' => $result['expires_at']->toISOString()],
            summary: 'IAM user forced password reset',
        );
        $this->securityEvents->log(
            eventType: 'account',
            action: 'user.password_reset.forced',
            status: 'success',
            actorId: $actor?->getKey(),
            entityType: 'iam_user',
            entityId: (string) $result['user']->getKey(),
            metadata: ['expires_at' => $result['expires_at']->toISOString()],
        );

        return $result;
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

        IamPasswordResetTokens::query()
            ->where('id_iam_users', $user->getKey())
            ->whereNull('revoked_at')
            ->update([
                'status' => 'revoked',
                'revoked_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
    }
}
