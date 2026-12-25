<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthScopes;

final readonly class DeactivateOAuthScopeAction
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
            $this->systemRecords->assertCanUpdate($oauthScope, 'oauth_scope');
            $before = $oauthScope->toArray();
            $oauthScope->status = 'inactive';
            $oauthScope->updated_by = $actorId;
            $oauthScope->saveOrFail();

            return $oauthScope->refresh();
        });

        $this->writeAudit('iam.oauth_scope.deactivated', $oauthScope, $before, $actorId, 'IAM OAuth scope deactivated');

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
