<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\CreateAccessScopeTypeData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;
use Illuminate\Support\Str;

final readonly class CreateAccessScopeTypeAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private IamCacheService $cacheService,
    ) {}

    public function execute(CreateAccessScopeTypeData $data, ?string $actorId = null): IamAccessScopeTypes
    {
        $accessScopeType = $this->transactions->run(function () use ($data, $actorId): IamAccessScopeTypes {
            $accessScopeType = new IamAccessScopeTypes();
            $accessScopeType->code = Str::lower(trim((string) $data->code));
            $accessScopeType->name = trim((string) $data->name);
            $accessScopeType->description = $data->description;
            $accessScopeType->status = $data->status ?? 'active';
            $accessScopeType->sort_order = $data->sortOrder ?? 0;
            $accessScopeType->metadata = $data->metadata;
            $accessScopeType->created_by = $actorId;
            $accessScopeType->updated_by = $actorId;
            $accessScopeType->saveOrFail();

            return $accessScopeType->refresh();
        });

        $this->cacheService->invalidateScopeType((string) $accessScopeType->getKey());
        $this->writeAudit('iam.access_scope_type.created', $accessScopeType, null, $actorId, 'IAM access scope type created');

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
