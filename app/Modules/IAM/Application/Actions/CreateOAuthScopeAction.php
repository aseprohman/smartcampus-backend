<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\CreateOAuthScopeData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthScopes;
use Illuminate\Support\Str;

final readonly class CreateOAuthScopeAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
    ) {}

    public function execute(CreateOAuthScopeData $data, ?string $actorId = null): IamOauthScopes
    {
        $oauthScope = $this->transactions->run(function () use ($data, $actorId): IamOauthScopes {
            $oauthScope = new IamOauthScopes();
            $oauthScope->code = Str::lower(trim((string) $data->code));
            $oauthScope->name = trim((string) $data->name);
            $oauthScope->description = $data->description;
            $oauthScope->status = $data->status ?? 'active';
            $oauthScope->is_default = $data->isDefault ?? false;
            $oauthScope->metadata = $data->metadata;
            $oauthScope->created_by = $actorId;
            $oauthScope->updated_by = $actorId;
            $oauthScope->saveOrFail();

            return $oauthScope->refresh();
        });

        $this->writeAudit('iam.oauth_scope.created', $oauthScope, null, $actorId, 'IAM OAuth scope created');

        return $oauthScope;
    }

    private function writeAudit(string $action, IamOauthScopes $oauthScope, ?array $before, ?string $actorId, string $summary): void
    {
        $this->auditLogger->log(
            action: $action,
            actorId: $actorId,
            entityType: 'iam_oauth_scope',
            entityId: (string) $oauthScope->getKey(),
            before: $before,
            after: $oauthScope->toArray(),
            metadata: [
                'code' => $oauthScope->code,
                'status' => $oauthScope->status,
                'is_default' => $oauthScope->is_default,
            ],
            summary: $summary,
        );
    }
}
