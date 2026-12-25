<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\UpdateAccessScopeTypeData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use Illuminate\Support\Str;

final readonly class UpdateAccessScopeTypeAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private IamCacheService $cacheService,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(string $accessScopeTypeId, UpdateAccessScopeTypeData $data, ?string $actorId = null): IamAccessScopeTypes
    {
        $before = [];

        $accessScopeType = $this->transactions->run(function () use ($accessScopeTypeId, $data, $actorId, &$before): IamAccessScopeTypes {
            /** @var AccessScopeType $accessScopeType */
            $accessScopeType = IamAccessScopeTypes::query()->findOrFail($accessScopeTypeId);
            $this->systemRecords->assertCanUpdate($accessScopeType, 'access_scope_type');
            $before = $accessScopeType->toArray();

            if ($data->code !== null) {
                $accessScopeType->code = Str::lower(trim($data->code));
            }

            if ($data->name !== null) {
                $accessScopeType->name = trim($data->name);
            }

            if ($data->description !== null) {
                $accessScopeType->description = $data->description;
            }

            if ($data->status !== null) {
                $accessScopeType->status = $data->status;
            }

            if ($data->sortOrder !== null) {
                $accessScopeType->sort_order = $data->sortOrder;
            }

            if ($data->metadata !== null) {
                $accessScopeType->metadata = $data->metadata;
            }

            $accessScopeType->updated_by = $actorId;
            $accessScopeType->saveOrFail();

            return $accessScopeType->refresh();
        });

        $this->cacheService->invalidateScopeType((string) $accessScopeType->getKey());
        $this->writeAudit('iam.access_scope_type.updated', $accessScopeType, $before, $actorId, 'IAM access scope type updated');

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
