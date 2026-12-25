<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SecurityEventService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserProfiles;

final readonly class UpdateUserProfileAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private SecurityEventService $securityEvents,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
    ) {}

    /**
     * @param array<string, mixed> $payload
     */
    public function execute(IamUsers $user, array $payload, ?IamUsers $actor = null): IamUsers
    {
        $before = $this->snapshot($user);

        $user = $this->transactions->run(function () use ($user, $payload): IamUsers {
            $this->systemRecords->assertCanUpdate($user, 'user');

            $profile = IamUserProfiles::withTrashed()
                ->forUser((string) $user->getKey())
                ->first() ?? new IamUserProfiles();
            $profile->id_iam_users = (int) $user->getKey();
            $profile->first_name = $payload['first_name'] ?? $profile->first_name;
            $profile->last_name = $payload['last_name'] ?? $profile->last_name;
            $profile->full_name = $this->resolveFullName($payload, $profile);
            $profile->phone = $payload['phone'] ?? $profile->phone;
            $profile->bio = $payload['bio'] ?? $profile->bio;
            $profile->locale = $payload['locale'] ?? $profile->locale;
            $profile->timezone = $payload['timezone'] ?? $profile->timezone;

            if (array_key_exists('metadata', $payload)) {
                $profile->metadata = $payload['metadata'];
            }

            $profile->deleted_at = null;
            $profile->deleted_by = null;
            $profile->saveOrFail();

            return $user->load(['profile', 'roles', 'directPermissions', 'accessScopes']);
        });

        $this->afterCommit($user, $before, $actor?->getKey());

        return $user;
    }

    private function resolveFullName(array $payload, IamUserProfiles $profile): ?string
    {
        if (array_key_exists('full_name', $payload)) {
            return $payload['full_name'];
        }

        $firstName = array_key_exists('first_name', $payload) ? $payload['first_name'] : $profile->first_name;
        $lastName = array_key_exists('last_name', $payload) ? $payload['last_name'] : $profile->last_name;
        $fullName = trim(implode(' ', array_filter([$firstName, $lastName], static fn (mixed $value): bool => is_string($value) && $value !== '')));

        return $fullName === '' ? null : $fullName;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshot(IamUsers $user): ?array
    {
        $profile = $user->loadMissing(['profile'])->profile;

        if (! $profile instanceof IamUserProfiles) {
            return null;
        }

        return [
            'id' => (string) $profile->getKey(),
            'first_name' => $profile->first_name,
            'last_name' => $profile->last_name,
            'full_name' => $profile->full_name,
            'phone' => $profile->phone,
            'bio' => $profile->bio,
            'locale' => $profile->locale,
            'timezone' => $profile->timezone,
            'metadata' => $profile->metadata,
        ];
    }

    private function afterCommit(IamUsers $user, ?array $before, ?string $actorId): void
    {
        $this->cacheService->invalidateUser((string) $user->getKey());
        $this->auditLogger->log(
            action: 'iam.user.profile.updated',
            actorId: $actorId,
            entityType: 'iam_user',
            entityId: (string) $user->getKey(),
            before: ['profile' => $before],
            after: ['profile' => $this->snapshot($user)],
            summary: 'IAM user profile updated',
        );
        $this->securityEvents->log(
            eventType: 'profile',
            action: 'iam.user.profile.updated',
            status: 'success',
            actorId: $actorId,
            entityType: 'iam_user',
            entityId: (string) $user->getKey(),
            summary: 'IAM user profile updated'
        );
    }
}
