<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SecurityEventService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoleAccessScopeRules;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class ReplaceRoleAccessScopeRulesAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private SecurityEventService $securityEvents,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
    ) {}

    /**
     * @param  array<int, string>  $accessScopeTypeIds
     */
    public function execute(IamRoles $role, array $accessScopeTypeIds, ?IamUsers $actor = null): IamRoles
    {
        $before = $this->snapshot($role);

        $role = $this->transactions->run(function () use ($role, $accessScopeTypeIds): IamRoles {
            $this->systemRecords->assertNotLocked($role, 'role');
            $this->systemRecords->assertCanAssign($role, 'role');

            $normalizedIds = $this->normalizeIds($accessScopeTypeIds);
            $scopeTypes = $this->resolveScopeTypes($normalizedIds);

            foreach ($scopeTypes as $scopeType) {
                $this->systemRecords->assertCanAssign($scopeType, 'access_scope_type');
            }

            IamRoleAccessScopeRules::query()
                ->where('id_iam_roles', $role->getKey())
                ->delete();

            foreach ($normalizedIds as $scopeTypeId) {
                $rule = new IamRoleAccessScopeRules;
                $rule->id_iam_roles = $role->getKey();
                $rule->id_iam_access_scope_types = $scopeTypeId;
                $rule->saveOrFail();
            }

            return $role->load(['permissions', 'users', 'accessScopeTypes']);
        });

        $this->afterCommit($role, $before, $actor?->getKey());

        return $role;
    }

    /**
     * @param  array<int, string>  $accessScopeTypeIds
     * @return array<int, string>
     */
    private function normalizeIds(array $accessScopeTypeIds): array
    {
        $normalizedIds = [];

        foreach ($accessScopeTypeIds as $accessScopeTypeId) {
            $accessScopeTypeId = trim((string) $accessScopeTypeId);

            if ($accessScopeTypeId === '') {
                throw new ApiException('Access scope type id is required.', 422, ErrorCode::VALIDATION_ERROR->value);
            }

            $normalizedIds[$accessScopeTypeId] = $accessScopeTypeId;
        }

        return array_values($normalizedIds);
    }

    /**
     * @param  array<int, string>  $accessScopeTypeIds
     * @return array<string, AccessScopeType>
     */
    private function resolveScopeTypes(array $accessScopeTypeIds): array
    {
        if ($accessScopeTypeIds === []) {
            return [];
        }

        $scopeTypes = IamAccessScopeTypes::query()
            ->whereKey($accessScopeTypeIds)
            ->where('status', 'active')
            ->get()
            ->keyBy(fn (IamAccessScopeTypes $scopeType): string => (string) $scopeType->getKey());

        if ($scopeTypes->count() !== count($accessScopeTypeIds)) {
            throw (new ModelNotFoundException)->setModel(IamAccessScopeTypes::class, $accessScopeTypeIds);
        }

        return $scopeTypes->all();
    }

    /**
     * @return array<int, array{id: string, code: string, name: string}>
     */
    private function snapshot(IamRoles $role): array
    {
        return $role->loadMissing(['accessScopeTypes'])->accessScopeTypes
            ->map(static fn (IamAccessScopeTypes $scopeType): array => [
                'id' => (string) $scopeType->getKey(),
                'code' => (string) $scopeType->code,
                'name' => (string) $scopeType->name,
            ])
            ->values()
            ->all();
    }

    private function afterCommit(IamRoles $role, array $before, ?string $actorId): void
    {
        $after = $this->snapshot($role);
        $scopeTypeIds = array_values(array_unique(array_merge(
            array_column($before, 'id'),
            array_column($after, 'id')
        )));

        $this->cacheService->invalidateRolePermissions((string) $role->getKey());
        foreach ($scopeTypeIds as $scopeTypeId) {
            $this->cacheService->invalidateUsersByScopeType((string) $scopeTypeId);
        }

        $this->auditLogger->log(
            action: 'iam.role.access_scope_rules.replaced',
            actorId: $actorId,
            entityType: 'iam_role',
            entityId: (string) $role->getKey(),
            before: ['access_scope_types' => $before],
            after: ['access_scope_types' => $after],
            metadata: ['access_scope_type_ids' => $scopeTypeIds],
            summary: 'IAM role access scope rules replaced',
        );
        $this->securityEvents->log(
            eventType: 'authorization',
            action: 'iam.role.access_scope_rules.replaced',
            status: 'success',
            actorId: $actorId,
            entityType: 'iam_role',
            entityId: (string) $role->getKey(),
            metadata: ['access_scope_type_ids' => $scopeTypeIds],
            summary: 'IAM role access scope rules replaced'
        );
    }
}
