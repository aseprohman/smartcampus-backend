<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserAccessScopes;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

final readonly class ReplaceUserScopesAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(IamUsers $user, array $scopes, ?IamUsers $actor = null): IamUsers
    {
        $before = $this->snapshot($user);

        $user = $this->transactions->run(function () use ($user, $scopes): IamUsers {
            $this->systemRecords->assertCanAssign($user, 'user');
            $scopes = $this->normalizeScopes($scopes);
            $scopeTypes = $this->resolveScopeTypes($scopes);

            foreach ($scopeTypes as $scopeType) {
                $this->systemRecords->assertCanAssign($scopeType, 'access_scope_type');
            }

            IamUserAccessScopes::query()
                ->where('id_iam_users', $user->getKey())
                ->delete();

            foreach ($scopes as $scope) {
                $scopeType = $scopeTypes[$scope['access_scope_type_id']];

                $userScope = new IamUserAccessScopes();
                $userScope->id_iam_users = $user->getKey();
                $userScope->id_iam_access_scope_types = $scopeType->getKey();
                $userScope->scope_value = $scope['scope_value'];
                $userScope->saveOrFail();
            }

            return $user->load(['profile', 'roles', 'directPermissions', 'accessScopes']);
        });

        $this->afterCommit('user.scopes.replaced', $user, $before, [
            'actor_id' => $actor?->getKey(),
            'scopes' => $scopes,
        ]);

        return $user;
    }

    /**
     * @param array<int, array<string, mixed>> $scopes
     * @return array<int, array{access_scope_type_id: string, scope_value: string}>
     */
    private function normalizeScopes(array $scopes): array
    {
        $normalized = [];

        foreach ($scopes as $scope) {
            if (! is_array($scope)) {
                throw new InvalidArgumentException('Each access scope must be an array.');
            }

            $scopeTypeId = trim((string) ($scope['access_scope_type_id'] ?? ''));
            $scopeValue = trim((string) ($scope['scope_value'] ?? ''));

            if ($scopeTypeId === '' || $scopeValue === '') {
                throw new InvalidArgumentException('Access scope type id and scope value are required.');
            }

            $key = $scopeTypeId . '|' . $scopeValue;

            $normalized[$key] = [
                'access_scope_type_id' => $scopeTypeId,
                'scope_value' => $scopeValue,
            ];
        }

        return array_values($normalized);
    }

    /**
     * @param array<int, array{access_scope_type_id: string, scope_value: string}> $scopes
     * @return array<string, AccessScopeType>
     */
    private function resolveScopeTypes(array $scopes): array
    {
        if ($scopes === []) {
            return [];
        }

        $scopeTypeIds = array_values(array_unique(array_map(
            static fn (array $scope): string => $scope['access_scope_type_id'],
            $scopes
        )));

        $scopeTypes = IamAccessScopeTypes::query()
            ->whereKey($scopeTypeIds)
            ->where('status', 'active')
            ->get()
            ->keyBy(fn (IamAccessScopeTypes $scopeType): string => (string) $scopeType->getKey());

        if ($scopeTypes->count() !== count($scopeTypeIds)) {
            throw (new ModelNotFoundException())->setModel(IamAccessScopeTypes::class, $scopeTypeIds);
        }

        return $scopeTypes->all();
    }

    protected function afterCommit(string $event, IamUsers $user, array $before, array $context = []): void
    {
        $this->cacheService->invalidateUser((string) $user->getKey());
        $this->auditLogger->recordMutation(
            action: $event,
            entity: $user,
            before: ['access_scopes' => $before],
            after: ['access_scopes' => $this->snapshot($user)],
            context: [
                'actor_id' => $context['actor_id'] ?? null,
                'entity_type' => 'iam_user',
            ],
            metadata: ['scopes' => $context['scopes'] ?? []],
            summary: 'IAM user scopes replaced',
        );
    }

    /**
     * @return array<int, array{access_scope_type_id: string, code: string, scope_value: string}>
     */
    private function snapshot(IamUsers $user): array
    {
        return $user->loadMissing(['accessScopes.accessScopeType'])->accessScopes
            ->map(static fn (IamUserAccessScopes $scope): array => [
                'access_scope_type_id' => (string) $scope->id_iam_access_scope_types,
                'code' => (string) optional($scope->accessScopeType)->code,
                'scope_value' => (string) $scope->scope_value,
            ])
            ->values()
            ->all();
    }
}
