<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;

final readonly class DeleteAccessScopeTypeAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(string $accessScopeTypeId, ?string $actorId = null): IamAccessScopeTypes
    {
        $before = [];

        $accessScopeType = $this->transactions->run(function () use ($accessScopeTypeId, $actorId, &$before): IamAccessScopeTypes {
            /** @var AccessScopeType $accessScopeType */
            $accessScopeType = IamAccessScopeTypes::query()->findOrFail($accessScopeTypeId);
            $this->systemRecords->assertCanDelete($accessScopeType, 'access_scope_type');
            $before = $accessScopeType->toArray();

            if ($accessScopeType->userAccessScopes()->exists() || $accessScopeType->roleAccessScopeRules()->exists()) {
                throw new ApiException(
                    'Access scope type cannot be deleted while still referenced.',
                    422,
                    ErrorCode::BUSINESS_RULE_VIOLATION->value
                );
            }

            $accessScopeType->updated_by = $actorId;
            $accessScopeType->deleted_by = $actorId;
            $accessScopeType->saveOrFail();
            $accessScopeType->delete();

            return $accessScopeType->refresh();
        });

        $this->cacheService->invalidateScopeType((string) $accessScopeType->getKey());
        $this->writeAudit('iam.access_scope_type.deleted', $accessScopeType, $before, $actorId, 'IAM access scope type deleted');

        return $accessScopeType;
    }

    private function writeAudit(
        string $action,
        IamAccessScopeTypes $accessScopeType,
        ?array $before,
        ?string $actorId,
        string $summary
    ): void {
        $this->auditLogger->log(
            action: $action,
            actorId: $actorId,
            entityType: 'iam_access_scope_type',
            entityId: (string) $accessScopeType->getKey(),
            before: $before,
            after: $accessScopeType->toArray(),
            metadata: [
                'code' => $accessScopeType->code,
                'status' => $accessScopeType->status,
            ],
            summary: $summary,
        );
    }
}
