<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthScopes;

final readonly class DeleteOAuthScopeAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(string $oauthScopeId, ?string $actorId = null): IamOauthScopes
    {
        $before = [];

        $oauthScope = $this->transactions->run(function () use ($oauthScopeId, $actorId, &$before): IamOauthScopes {
            /** @var OAuthScope $oauthScope */
            $oauthScope = IamOauthScopes::query()->findOrFail($oauthScopeId);
            $this->systemRecords->assertCanDelete($oauthScope, 'oauth_scope');
            $before = $oauthScope->toArray();

            if ($oauthScope->clients()->exists()) {
                throw new ApiException(
                    'OAuth scope cannot be deleted while assigned to active clients.',
                    422,
                    ErrorCode::BUSINESS_RULE_VIOLATION->value
                );
            }

            $oauthScope->updated_by = $actorId;
            $oauthScope->deleted_by = $actorId;
            $oauthScope->saveOrFail();
            $oauthScope->delete();

            return $oauthScope->refresh();
        });

        $this->writeAudit('iam.oauth_scope.deleted', $oauthScope, $before, $actorId, 'IAM OAuth scope deleted');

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
